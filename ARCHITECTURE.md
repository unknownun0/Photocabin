# Photography Event Booking System — Architecture

## 1. Database Schema (MySQL)

### 1.1 Core Tables

```sql
-- ============================================================
-- users: Admin (photographer) and Client accounts
-- ============================================================
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role` ENUM('admin','client') NOT NULL DEFAULT 'client',
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(20),
    `password` VARCHAR(255) NOT NULL,
    `avatar` VARCHAR(255),
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_role` (`role`),
    INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- services: Photography packages offered by the admin
-- ============================================================
CREATE TABLE `services` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(150) NOT NULL UNIQUE,
    `description` TEXT,
    `price` DECIMAL(10,2) NOT NULL,
    `deposit_percent` TINYINT UNSIGNED NOT NULL DEFAULT 50,
    `duration_hours` DECIMAL(4,1) NOT NULL DEFAULT 2.0,
    `max_photos` INT UNSIGNED DEFAULT NULL,
    `features` JSON,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- bookings: Core booking records
-- ============================================================
CREATE TABLE `bookings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `booking_ref` VARCHAR(20) NOT NULL UNIQUE,
    `client_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `status` ENUM('draft','pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'draft',
    `event_date` DATE NOT NULL,
    `event_address` VARCHAR(255),
    `event_city` VARCHAR(100),
    `event_notes` TEXT,
    `guest_count` INT UNSIGNED DEFAULT NULL,
    `day_slot_index` TINYINT UNSIGNED NOT NULL COMMENT '0,1,2 — max 3 per day',
    `approved_at` TIMESTAMP NULL,
    `cancelled_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_client` (`client_id`),
    INDEX `idx_service` (`service_id`),
    INDEX `idx_event_date` (`event_date`),
    INDEX `idx_status` (`status`),
    INDEX `idx_date_status` (`event_date`, `status`),
    CONSTRAINT `fk_bookings_client` FOREIGN KEY (`client_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bookings_service` FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- payments: Tracks full and partial payments
-- ============================================================
CREATE TABLE `payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT UNSIGNED NOT NULL,
    `payment_type` ENUM('full','deposit','balance') NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `payment_method` VARCHAR(50) DEFAULT 'credit_card',
    `transaction_id` VARCHAR(100) UNIQUE,
    `gateway_response` JSON,
    `status` ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
    `paid_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_booking` (`booking_id`),
    INDEX `idx_transaction` (`transaction_id`),
    CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- calendar_slots: Pre-computed daily availability
-- ============================================================
CREATE TABLE `calendar_slots` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `event_date` DATE NOT NULL UNIQUE,
    `booked_count` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 to 3',
    `max_slots` TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `is_available` TINYINT(1) GENERATED ALWAYS AS (IF(`booked_count` < `max_slots`, 1, 0)) STORED,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_date` (`event_date`),
    INDEX `idx_available` (`is_available`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- email_logs: Audit trail for automated emails
-- ============================================================
CREATE TABLE `email_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT UNSIGNED NOT NULL,
    `recipient` VARCHAR(100) NOT NULL,
    `type` ENUM('receipt','confirmation','approval','reminder') NOT NULL,
    `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('sent','failed') DEFAULT 'sent',
    INDEX `idx_booking` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 1.2 Entity Relationship

```
users (1) ─────< bookings >────── (1) services
                  │
                  └──────< payments
                  
calendar_slots (standalone, indexed by event_date)
email_logs (audit, linked to booking_id)
```

### 1.3 3-Bookings-Per-Day Logic

The `calendar_slots` table acts as the **source of truth** for availability:

- `booked_count` starts at `0` and increments atomically when an admin approves a booking.
- The generated column `is_available` = 1 when `booked_count < max_slots` (3).
- When a client views the calendar, only dates with `is_available = 1` are clickable.
- The `bookings.event_date` + `bookings.day_slot_index` (0, 1, or 2) together enforce uniqueness — a UNIQUE constraint on `(event_date, day_slot_index)` prevents double-booking a slot.

```sql
ALTER TABLE `bookings` ADD UNIQUE INDEX `uq_date_slot` (`event_date`, `day_slot_index`);
```

When approving a booking, the system:

```text
1. BEGIN TRANSACTION
2. SELECT booked_count FROM calendar_slots WHERE event_date = ? FOR UPDATE
3. IF booked_count >= 3 THEN ROLLBACK — date is full
4. UPDATE bookings SET status = 'approved', day_slot_index = booked_count
5. UPDATE calendar_slots SET booked_count = booked_count + 1
6. INSERT email_logs (receipt + confirmation)
7. COMMIT
```

---

## 2. Multi-Step Booking Workflow

### 2.1 State Machine

```
                    ┌─────────────────────┐
                    │       DRAFT         │
                    │  (not yet paid)     │
                    └────────┬────────────┘
                             │
                     Client submits payment
                             │
                             ▼
                    ┌─────────────────────┐
                    │      PENDING        │  ← Admin reviews
                    │  (awaiting approval)│
                    └────────┬────────────┘
                             │
                    ┌────────┴────────┐
                    │                 │
                    ▼                 ▼
          ┌──────────────┐  ┌──────────────┐
          │  APPROVED    │  │  REJECTED    │
          │ (locked in)  │  │              │
          └──────┬───────┘  └──────────────┘
                 │
          ┌──────┴───────┐
          │  COMPLETED   │
          │ (event done) │
          └──────────────┘

Can also transition from DRAFT/PENDING → CANCELLED (client or admin).
```

### 2.2 Client Funnel — 4 Steps

#### Step 1: Service Selection
- Client lands on `/services` page showing all active packages.
- Each card shows: name, price, duration, features list.
- Client clicks "Select" → stored in session/state as `service_id`.

#### Step 2: Date & Location
- Calendar renders using data from `calendar_slots` WHERE `is_available = 1`.
- Disabled/ grayed-out dates have `booked_count >= 3`.
- Client picks a date → validates it's still available via AJAX.
- Client enters: event address, city, optional notes.

#### Step 3: Client Details
- Pre-filled if returning client (from session / JWT).
- Fields: Full Name, Email, Phone, Event Notes, Guest Count.
- Validation on submit.

#### Step 4: Payment
- Two radio options:
  - **Full Payment** — amount = `service.price`
  - **Downpayment (50%)** — amount = `service.price × (deposit_percent / 100)`
- Client enters card details → front-end calls payment gateway.
- On success response → back-end receives webhook / direct callback:

**Server-side on payment success:**
1. Insert `bookings` row with status = `pending`, `day_slot_index` = NULL (assigned at approval).
2. Insert `payments` row with `status = 'completed'`.
3. If downpayment: second `payments` row for `balance` with `status = 'pending'`.
4. Generate PDF receipt.
5. Send email to client with receipt + booking confirmation notice.
6. Admin dashboard shows new "Pending" badge.

---

## 3. Availability State Management

### 3.1 Calendar Rendering

```
GET /api/calendar?month=2026-07&year=2026

Response:
{
  "dates": [
    { "date": "2026-07-01", "available": true,  "booked": 2, "max": 3 },
    { "date": "2026-07-02", "available": false, "booked": 3, "max": 3 },
    ...
  ]
}
```

Front-end uses this to:
- Highlight green = available (booked < 3)
- Gray + "Fully Booked" label = booked >= 3
- Disable past dates

### 3.2 Pre-Payment Availability Check

Before Step 4 renders the Pay button, the front-end calls:

```
POST /api/booking/validate-availability
Body: { service_id, event_date }

Response:
{ "available": true, "day_slot_index": 2 }
```

If `available` is false, show "Sorry, this date just became fully booked" and return to Step 2.

### 3.3 Slot Assignment (atomic)

Slot index is assigned at **approval time**, not at booking time. This prevents a race condition where:
- Client A books date X (pending)
- Client B books date X (pending)
- Admin approves A → slot 0
- Admin approves B → slot 1
Both approved successfully because slot count incremented atomically.

The `SELECT ... FOR UPDATE` on `calendar_slots` prevents two simultaneous approvals from exceeding 3.

---

## 4. API Endpoint Outline

### 4.1 Public / Client Endpoints

| Method | Endpoint | Purpose |
|--------|----------|---------|
| GET | `/api/services` | List all active services |
| GET | `/api/services/:slug` | Single service details |
| GET | `/api/calendar?month=&year=` | Monthly availability data |
| POST | `/api/booking/validate-availability` | Check date still free before payment |
| POST | `/api/booking/create` | Create booking (after payment success) |
| POST | `/api/payment/webhook` | Payment gateway callback |
| GET | `/api/bookings/:ref` | Client views their booking status |
| POST | `/api/bookings/:ref/cancel` | Client cancels (if status = pending) |
| GET | `/api/bookings/:ref/receipt` | Download PDF receipt |

### 4.2 Admin Endpoints

| Method | Endpoint | Purpose |
|--------|----------|---------|
| POST | `/api/admin/login` | Admin login |
| GET | `/api/admin/bookings` | List all bookings (filterable by status, date) |
| GET | `/api/admin/bookings/:id` | Single booking detail |
| POST | `/api/admin/bookings/:id/approve` | Approve + lock slot (atomic) |
| POST | `/api/admin/bookings/:id/reject` | Reject with reason |
| POST | `/api/admin/services` | Create service |
| PUT | `/api/admin/services/:id` | Update service |
| DELETE | `/api/admin/services/:id` | Deactivate service |
| GET | `/api/admin/dashboard` | Revenue, pending count, upcoming events |
| GET | `/api/admin/calendar` | Full calendar with all bookings |

### 4.3 Payment Webhook Flow

```text
Client Browser                          Your Server                     Payment Gateway
     │                                      │                               │
     │──── POST /api/booking/create ────────>│                               │
     │                                      │                               │
     │<── 200 { payment_url, booking_ref } ──│                               │
     │                                      │                               │
     │──── redirect to payment_url ──────────│──────────────────────────────>│
     │                                      │                               │
     │                                      │<── POST /api/payment/webhook ──│
     │                                      │    { transaction_id, status } │
     │                                      │                               │
     │                                      │── BEGIN TRANSACTION ──────────│
     │                                      │── INSERT bookings (pending)   │
     │                                      │── INSERT payment (completed)  │
     │                                      │── IF deposit: create balance  │
     │                                      │   payment record (pending)    │
     │                                      │── COMMIT                      │
     │                                      │── ASYNC: generate receipt PDF │
     │                                      │── ASYNC: send email           │
     │                                      │                               │
     │<── redirect to /booking/<ref>/success │                               │
```

### 4.4 Admin Approval (atomic slot lock)

```text
POST /api/admin/bookings/:id/approve

Server:
  BEGIN TRANSACTION
  SELECT booked_count FROM calendar_slots
    WHERE event_date = :date FOR UPDATE
  IF booked_count >= 3 → return 409 Conflict
  UPDATE bookings SET status = 'approved',
    day_slot_index = booked_count,
    approved_at = NOW()
  UPDATE calendar_slots SET booked_count = booked_count + 1
  COMMIT

  ASYNC:
    - Send approval confirmation email to client
    - (Optional) Push calendar update via WebSocket/SSE

  Return 200 { booking_ref, day_slot_index, status: 'approved' }
```

---

## 5. Key Design Decisions

| Decision | Rationale |
|----------|-----------|
| Slot index assigned at approval, not booking | Prevents race condition where 3 pending bookings exist for 1 day and all get approved |
| `calendar_slots` as separate table | Avoids counting `WHERE status = 'approved'` on every calendar query; single-row read is fast |
| Generated column `is_available` | Eliminates application-level logic errors; the DB guarantees correctness |
| Payment webhook is idempotent | `transaction_id` UNIQUE constraint prevents double-processing |
| Email + receipt generation is async | The HTTP response must not block on PDF/mail; use queue (e.g., Redis + worker) |
| `booking_ref` is human-readable | Format: `PEC-20260701-XXXX` (prefix + date + random) for easy reference |

---

## 6. Recommended Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | CodeIgniter 4 / Laravel / Node.js (Express) |
| Database | MySQL 8+ (InnoDB, transactions, `FOR UPDATE`) |
| Queue | Redis + queue worker (for emails, PDF gen) |
| Frontend | React / Vue / Bootstrap 5 + jQuery |
| Payment | Stripe / PayMongo / PayPal (webhook) |
| Calendar | FullCalendar.js (front-end) |
| PDF | DomPDF / wkhtmltopdf |
| Email | PHPMailer / Laravel Mail / SendGrid API |
