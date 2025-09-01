<?php
function renderCourseCard($course) {
    ob_start();
    ?>
    <div class="col-md-6 mb-4">
        <div class="card h-100">
            <?php if (!empty($course['image_url'])): ?>
                <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" style="height: 200px; object-fit: cover;">
            <?php else: ?>
                <img src="https://via.placeholder.com/300x200" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" style="height: 200px; object-fit: cover;">
            <?php endif; ?>
            <div class="card-body">
                <span class="badge bg-primary"><?php echo $course['category_name']; ?></span>
                <h5 class="card-title mt-2"><?php echo $course['title']; ?></h5>
                <p class="card-text"><?php echo substr($course['description'], 0, 100); ?>...</p>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="h5 mb-0">₹ <?php echo $course['price']; ?></span>
                    <a href="course_detail.php?id=<?php echo $course['id']; ?>" class="btn btn-primary">View Details</a>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function renderAlert($type, $message) {
    ob_start();
    ?>
    <div class="alert alert-<?php echo $type; ?> alert-dismissible fade show" role="alert">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php
    return ob_get_clean();
}
?>