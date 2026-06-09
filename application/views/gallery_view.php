<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="text-center mb-10">
        <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 bg-accent">
            <i class="fas fa-images text-white text-2xl"></i>
        </div>
        <h1 class="text-4xl font-bold text-white">Our Gallery</h1>
        <p class="text-gray-400 mt-2">Moments captured by The Photo Cabin</p>
    </div>

    <?php if (empty($images)): ?>
    <div class="text-center py-20">
        <i class="fas fa-folder-open text-gray-500 text-5xl mb-4"></i>
        <p class="text-gray-400">No images in the gallery yet.</p>
    </div>
    <?php else: ?>
    <div class="gallery-page-grid">
        <?php foreach ($images as $img): ?>
        <a href="<?php echo base_url($img); ?>" target="_blank" class="gallery-page-item">
            <div class="aspect-square overflow-hidden">
                <img src="<?php echo base_url($img); ?>" alt="Gallery image" loading="lazy">
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
