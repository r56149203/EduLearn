<?php include 'header.php'; ?>

<!-- Hero Section -->
<section class="hero-section bg-primary text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold">Learn Anything, Anytime</h1>
                <p class="lead">Join thousands of students learning with our comprehensive courses and mock tests.</p>
                <a href="course.php" class="btn btn-light btn-lg mt-3">Explore Courses</a>
                <a href="quiz.php" class="btn btn-outline-light btn-lg mt-3 ms-2">Take Mock Tests</a>
            </div>
            <div class="col-lg-6">
                <img src="images/blog-3.jpg" alt="Learning Illustration" class="img-fluid rounded">
            </div>
        </div>
    </div>
</section>

<!-- Featured Courses -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Featured Courses</h2>
        <div class="row">
            <?php
            // Fetch featured courses
            $stmt = $pdo->query("SELECT courses.*, categories.name as category_name 
                                FROM courses 
                                JOIN categories ON courses.category_id = categories.id 
                                LIMIT 3");
            $courses = $stmt->fetchAll();
            
            foreach ($courses as $course):
            ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <!-- <img src="https://via.placeholder.com/300x200" class="card-img-top" alt="<?php echo $course['title']; ?>"> -->
                    <!-- In your course_detail.php page, replace the static image with: -->
                    <?php if (!empty($course['image_url'])): ?>
                    <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" style="height: 300px; object-fit: cover;">
                    <?php else: ?>
                    <img src="https://via.placeholder.com/800x400" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" style="height: 300px; object-fit: cover;">
                    <?php endif; ?>
                    <div class="card-body">
                        <span class="badge bg-primary"><?php echo $course['category_name']; ?></span>
                        <h5 class="card-title mt-2"><?php echo $course['title']; ?></h5>
                        <p class="card-text"><?php echo substr($course['description'], 0, 100); ?>...</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="h5 mb-0">$<?php echo $course['price']; ?></span>
                            <a href="course_detail.php?id=<?php echo $course['id']; ?>" class="btn btn-primary">View Details</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a href="course.php" class="btn btn-outline-primary">View All Courses</a>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5">Browse by Category</h2>
        <div class="row">
            <?php
            // Fetch categories
            $stmt = $pdo->query("SELECT * FROM categories");
            $categories = $stmt->fetchAll();
            
            foreach ($categories as $category):
            ?>
            <div class="col-md-3 mb-4">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <i class="fas fa-book fa-3x text-primary mb-3"></i>
                        <h5 class="card-title"><?php echo $category['name']; ?></h5>
                        <p class="card-text"><?php echo $category['description']; ?></p>
                        <a href="course.php?category=<?php echo $category['id']; ?>" class="btn btn-outline-primary">Explore</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">What Our Students Say</h2>
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex mb-3">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                        <p class="card-text">"The courses are well-structured and the instructors are knowledgeable. I've learned so much!"</p>
                        <div class="d-flex align-items-center">
                            <img src="images/s1.png" alt="Student" class="rounded-circle me-3" style="width: 56px;">
                            <div>
                                <h6 class="mb-0">John Doe</h6>
                                <small class="text-muted">Web Development Student</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex mb-3">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                        <p class="card-text">"The mock tests helped me prepare for my exams. The platform is user-friendly and effective."</p>
                        <div class="d-flex align-items-center">
                            <img src="images/s2.png" alt="Student" class="rounded-circle me-3" style="width: 56px;">
                            <div>
                                <h6 class="mb-0">Jane Smith</h6>
                                <small class="text-muted">Mathematics Student</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex mb-3">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                        </div>
                        <p class="card-text">"I appreciate the quality of content and the support from the community. Highly recommended!"</p>
                        <div class="d-flex align-items-center">
                            <img src="images/s3.png" alt="Student" class="rounded-circle me-3" style="width: 56px;">
                            <div>
                                <h6 class="mb-0">Robert Johnson</h6>
                                <small class="text-muted">Business Student</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>