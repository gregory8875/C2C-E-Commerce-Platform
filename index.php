<?php
    // Starting a session for user
    session_start();

    // database properties
    $host = "sql110.infinityfree.com";
    $db_user = "if0_38962628";
    $db_password = "Greg20040716";
    $db_name = "if0_38962628_iteca";

    // Connection to db
    $conn = new mysqli($host, $db_user, $db_password, $db_name);
    // check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Selects from products and user databases
    if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
        $searchTerm = "%" . $conn->real_escape_string(trim($_GET['q'])) . "%";
        $sql = "SELECT products.*, users.full_name 
                FROM products 
                JOIN users ON products.user_id = users.id 
                WHERE products.status = 'approved' 
                AND (products.title LIKE '$searchTerm' OR products.description LIKE '$searchTerm') 
                ORDER BY products.id DESC";
    } else {
        $sql = "SELECT products.*, users.full_name 
                FROM products 
                JOIN users ON products.user_id = users.id 
                WHERE products.status = 'approved' 
                ORDER BY products.id DESC";
}
    // perform query and store result
    $result = $conn->query($sql);
?>

<!-- Start HTML -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShapShap</title>
    <link rel="stylesheet" href="bootstrap.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

</head>
<body>
    

    <!-- navigation bar -->
    <nav class="navbar navbar-expand-md bg-light navbar-light border-bottom backdrop-blur shadow-sm sticky-top" style="background: linear-gradient(to right, black 0%, green 40%, yellow 60%, white 100%);">
        <div class="container py-2">
            <a href="#" class="navbar-brand d-flex align-items-center gap-2 text-white fw-bold fs-4 m-0 p-0 mb-2">
                <i class="bi bi-lightning-fill" style="color: #FFB400; font-size: 1.6rem;"></i>
                <span style="letter-spacing: 2px;">ShapShap</span>
            </a>



            <!-- navigation button for smaller screen -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navmenu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navigation bar items -->
            <div class="collapse navbar-collapse" id="navmenu">
                <ul class="navbar-nav ms-auto">
                    

                    <?php if (isset($_SESSION['loggedin'])): ?> 
                        <!-- If user is logged in -->
                        <li class="nav-item">
                            <form action="upload.html" method="get">
                                <button type="submit" class="btn btn-primary me-2 mb-2 mb-md-0">Sell an Item</button>
                            </form>                        
                            
                        </li>

                        <!-- Search bar -->
                        <li class="nav-item">
                            <form class="d-flex" role="search" action="index.php" method="$_GET">
                                <div class="input-group">
                                    <input type="search" class="form-control mb-2" name="q" placeholder="Search" aria-label="Search" />
                                    <button class="btn btn-success me-2 mb-2" type="submit">
                                        <i class="bi bi-caret-right"></i>
                                    </button>
                                </div>
                            </form>
                        </li>     
                        
                        <!-- Account Circle -->
                        <li class="nav-item dropdown">
                            <a class="nav-link p-0" href="#" id="userMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="rounded-circle bg-primary text-white d-flex justify-content-center align-items-center me-2 mb-2" style="width: 35px; height: 35px;">
                                    <?php
                                        $initials = '??';
                                        if (isset($_SESSION['full_name'])) {
                                            $nameParts = explode(' ', $_SESSION['full_name']);
                                            $initials = strtoupper(substr($nameParts[0], 0, 1));
                                            if (isset($nameParts[1])) {
                                                $initials .= strtoupper(substr($nameParts[1], 0, 1));
                                            } elseif (strlen($nameParts[0]) > 1) {
                                                $initials .= strtoupper(substr($nameParts[0], 1, 1));
                                            }
                                        }
                                        echo $initials;
                                    ?>
                                </div>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                                <li><a class="dropdown-item" href="saved_items.php">Saved Items</a></li>
                                <li><a class="dropdown-item" href="uploaded_items.php">My Uploads</a></li>
                            </ul>
                        </li>

                        <!-- Logout button -->
                        <li class="nav-item">
                            <form action="logout.php" method="get">
                                <button type="submit" class="btn btn-outline-danger me2">Logout</button>
                            </form>
                        </li>
                    <?php else: ?>
                        <!-- If user is not logged in -->
                        <li class="nav-item">
                            <form action="upload.html" method="get">
                                <button type="submit" class="btn btn-primary me-2 mb-2 mb-md-0">Sell an Item</button>
                            </form>
                        </li>
                                  
                        <!-- Search bar -->
                        <li class="nav-item">
                            <form class="d-flex" role="search" action="index.php" method="$_GET">
                                <div class="input-group">
                                    <input type="search" class="form-control mb-2" name="q" placeholder="Search" aria-label="Search" />
                                    <button class="btn btn-success me-2 mb-2" type="submit">
                                        <i class="bi bi-caret-right"></i>
                                    </button>
                                </div>
                            </form>
                        </li>  

                        <!-- Login Button -->
                        <li class="nav-item">
                            <form action="login.html" method="get">
                                <button type="submit" class="btn btn-outline-primary">Login</button>
                            </form>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            
        </div>
    </nav>

    <!-- Card Section -->
    <div class="container">
        <div class="row g-4 row-cols-2 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 mt-2 mb-2">

            <?php 
            while($row = $result->fetch_assoc()): 
                $product_id = $row['id'];

                // Fetch thumbnail
                $thumb_sql = "SELECT image_url FROM product_images WHERE product_id = $product_id LIMIT 1";
                $thumb_result = $conn->query($thumb_sql);
                $thumbnail = ($thumb_result && $thumb_result->num_rows > 0)
                    ? $thumb_result->fetch_assoc()['image_url']
                    : $row['image'];
            ?>

                <!-- Card Layout -->
                <div class="col-md-4">
                    <div class="card shadow h-100" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#productModal<?= $product_id ?>">
                        <div class="ratio ratio-4x3">
                            <img src="<?= htmlspecialchars($thumbnail) ?>" class="card-img-top object-fit-cover" alt="Product Image">
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
                            <p class="card-text text-truncate"><?= htmlspecialchars($row['description']) ?></p>
                            <p class="text-primary fw-bold">R<?= number_format($row['price'], 2) ?></p>
                            <a href="#" class="btn btn-outline-primary mt-auto">More info</a>
                        </div>
                    </div>
                </div>

                <!-- Modal -->
                <div class="modal fade mt-0" id="productModal<?= $product_id ?>" tabindex="-1" aria-labelledby="productModalLabel<?= $product_id ?>" aria-hidden="true">
                    <div class="modal-dialog modal-lg mt-4">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="productModalLabel<?= $product_id ?>"><?= htmlspecialchars($row['title']) ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <!-- Bootstrap Carousel -->
                                <?php
                                $img_sql = "SELECT image_url FROM product_images WHERE product_id = $product_id";
                                $img_result = $conn->query($img_sql);

                                // Fetch images into an array so we can use them in multiple places
                                $images = [];
                                if ($img_result && $img_result->num_rows > 0) {
                                    while ($img = $img_result->fetch_assoc()) {
                                        $images[] = $img['image_url'];
                                    }
                                }
                                ?>

                                
                                <div id="carousel<?= $product_id ?>" class="carousel slide mb-3" data-bs-ride="carousel" style="height: 400px;">
                                    <!-- Carousel Indicators -->
                                    <?php if (count($images) > 0): ?>
                                        <div class="carousel-indicators bg-dark bg-opacity-50 rounded p-1">
                                            <?php foreach ($images as $index => $image_url): ?>
                                                <button type="button" data-bs-target="#carousel<?= $product_id ?>" data-bs-slide-to="<?= $index ?>"
                                                        class="<?= $index === 0 ? 'active' : '' ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>"
                                                        aria-label="Slide <?= $index + 1 ?>"></button>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="carousel-inner" style="max-height: 500px;">
                                        <?php if (count($images) > 0): ?>
                                            <?php foreach ($images as $index => $image_url): ?>
                                                <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                                                    <div class="d-flex justify-content-center align-items-center" style="height: 400px; background-color: #f8f9fa;">
                                                        <img src="<?= htmlspecialchars($image_url) ?>" class="img-fluid object-fit-contain h-100" style="max-height: 100%; max-width: 100%;" alt="Product Image">
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="carousel-item active">
                                                <div class="d-flex justify-content-center align-items-center" style="height: 400px; background-color: #f8f9fa;">
                                                    <img src="<?= htmlspecialchars($row['image']) ?>" class="img-fluid object-fit-contain h-100" style="max-height: 100%; max-width: 100%;" alt="Fallback Image">
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>


                                    <?php if (count($images) > 1): ?>
                                        <button class="carousel-control-prev" type="button" data-bs-target="#carousel<?= $product_id ?>" data-bs-slide="prev">
                                            <i class="bi-caret-left-fill text-dark fs-1"></i>
                                        </button>
                                        <button class="carousel-control-next" type="button" data-bs-target="#carousel<?= $product_id ?>" data-bs-slide="next">
                                            <i class="bi-caret-right-fill text-dark fs-1"></i>
                                        </button>
                                    <?php endif; ?>

                                    <button class="btn btn-dark position-absolute top-0 end-0 m-2 z-3" onclick="enterFullscreen(this)">
                                        <i class="bi bi-arrows-fullscreen"></i>
                                    </button>

                                </div>

                                <!-- Modal Body -->
                                <p><strong>Description:</strong> <?= nl2br(htmlspecialchars($row['description'])) ?></p>
                                <p><strong>Price:</strong> <span class="text-primary fw-bold">R<?= number_format($row['price'], 2) ?></span></p>
                                <p><strong>Seller:</strong> <?= htmlspecialchars($row['full_name'] ?? 'Unknown') ?></p>

                                <!-- Map -->
                                <?php if (!empty($row['latitude']) && !empty($row['longitude'])): ?>
                                    <div class="my-3">
                                        <p><strong>Location:</strong></p>
                                        <div class="ratio ratio-16x9">
                                            <iframe
                                                width="100%"
                                                height="100%"
                                                style="border:0;"
                                                loading="lazy"
                                                allowfullscreen
                                                referrerpolicy="no-referrer-when-downgrade"
                                                src="https://www.google.com/maps/embed/v1/view?key=AIzaSyBtVpBtxCgqzmF7_ID853DGUShcZJPPzxM
                                                &center=<?= $row['latitude'] ?>,<?= $row['longitude'] ?>&zoom=14&maptype=roadmap">
                                            </iframe>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <a href="https://wa.me/27796647339?text=Hello%2C%20I%27m%20interested%20in%20your%20listing%21" class="btn btn-primary">Contact Seller</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>

        </div>
    </div>

    <!-- script for entering full screen images -->
    <script>
        function enterFullscreen(button) {
            const carousel = button.closest(".carousel");
            const carouselInner = carousel.querySelector(".carousel-inner");
            const carouselItems = carousel.querySelectorAll(".carousel-item > div");

            if (!document.fullscreenElement) {
                carousel.requestFullscreen().then(() => {
                    // Set solid black background
                    carousel.style.backgroundColor = "#000";

                    // Adjust carousel height for fullscreen
                    carousel.style.height = "100vh";
                    carousel.style.maxHeight = "100vh";

                    if (carouselInner) {
                        carouselInner.style.maxHeight = "100vh";
                        carouselInner.style.height = "100vh";
                    }

                    // Make each carousel item fill the screen and have black background
                    carouselItems.forEach(itemDiv => {
                        itemDiv.style.height = "100vh";
                        itemDiv.style.backgroundColor = "#000";
                    });
                }).catch(err => console.error("Error entering fullscreen:", err));
            } else {
                document.exitFullscreen().then(() => {
                    // Reset styles when exiting fullscreen
                    carousel.style.height = "400px";
                    carousel.style.maxHeight = "500px";
                    carousel.style.backgroundColor = "";

                    if (carouselInner) {
                        carouselInner.style.maxHeight = "500px";
                        carouselInner.style.height = "";
                    }

                    carouselItems.forEach(itemDiv => {
                        itemDiv.style.height = "400px";
                        itemDiv.style.backgroundColor = "";
                    });
                }).catch(err => console.error("Error exiting fullscreen:", err));
            }
        }


        //remove the class on manual ESC press
        document.addEventListener('fullscreenchange', () => {
            if (!document.fullscreenElement) {
                document.querySelectorAll('.carousel').forEach(carousel => {
                    carousel.classList.remove("fullscreen-active");

                    carousel.style.height = "400px";
                    carousel.style.maxHeight = "500px";

                    const carouselInner = carousel.querySelector(".carousel-inner");
                    if (carouselInner) {
                        carouselInner.style.maxHeight = "500px";
                        carouselInner.style.height = "";
                    }

                    carousel.querySelectorAll(".carousel-item > div").forEach(itemDiv => {
                        itemDiv.style.height = "400px";
                    });
                });
            }
        });



    </script>

    <!-- Inclusion of bootstrap -->
    <script src="bootstrap.bundle.min.js"></script> 
</body>
</html>