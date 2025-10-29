<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.html");
    exit;
}

// Check user role
if ($_SESSION["role"] !== "admin" && $_SESSION["role"] !== "manager") {
    die("Access denied.");
}

// DB connection
$host = "sql110.infinityfree.com";
$db_user = "if0_38962628";
$db_password = "Greg20040716";
$db_name = "if0_38962628_iteca";

$conn = mysqli_connect($host, $db_user, $db_password, $db_name);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Handle Approve/Deny
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    $action = $_POST['action'];

    if (in_array($action, ['approved', 'denied'])) {
        $stmt = $conn->prepare("UPDATE products SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $action, $product_id);
        $stmt->execute();
        $stmt->close();
        header("Location: admin_dashboard.php");
        exit();
    }
}

// Fetch stats
$user_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total_users FROM users"))['total_users'];
$product_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total_products FROM products"))['total_products'];
$pending_products = mysqli_query($conn, "SELECT * FROM products WHERE status = 'pending'");
?>

<!-- Start HTML -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

</head>
<body>
<div class="container mt-5">
    <h2>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h2>
    <p class="lead">Admin Dashboard</p>

    <!-- Card layout -->
    <div class="row mb-4">
        <div class="col-md-4 me-2 mb-2">
            <div class="card text-bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Total Users</h5>
                    <p class="card-text fs-3"><?php echo $user_count; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-bg-success">
                <div class="card-body">
                    <h5 class="card-title">Total Products</h5>
                    <p class="card-text fs-3"><?php echo $product_count; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Displaying of listings to be approved/denied -->
    <h4>Pending Listings</h4>
    <?php if (mysqli_num_rows($pending_products) > 0): ?>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Description</th>
                    <th>Owner</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php while ($row = mysqli_fetch_assoc($pending_products)): ?>
                    <tr>
                        <td><?php echo $row["id"]; ?></td>
                        <td><?php echo htmlspecialchars($row["title"]); ?></td>
                        <td><?php echo htmlspecialchars($row["description"]); ?></td>
                        <td><?php echo htmlspecialchars($row["user_id"]); ?></td>
                       <td>
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#productModal-<?php echo $row['id']; ?>">
                                View
                            </button>
                        </td>
                    </tr>

                    <!-- Modal -->
                    <div class="modal fade mt-0" id="productModal-<?php echo $row['id']; ?>" tabindex="-1" aria-labelledby="productModalLabel<?php echo $row['id']; ?>" aria-hidden="true">
                        <div class="modal-dialog modal-lg mt-4">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="productModalLabel<?php echo $row['id']; ?>"><?= htmlspecialchars($row['title']) ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <!-- Bootstrap Carousel -->
                                    <?php
                                    $img_sql = "SELECT image_url FROM product_images WHERE product_id = ". intval($row['id']);
                                    $img_result = $conn->query($img_sql);

                                    // Fetch images into an array so we can use them in multiple places
                                    $images = [];
                                    if ($img_result && $img_result->num_rows > 0) {
                                        while ($img = $img_result->fetch_assoc()) {
                                            $images[] = $img['image_url'];
                                        }
                                    }
                                    ?>

                                    
                                    <div id="carousel<?php echo $row['id']; ?>" class="carousel slide mb-3" data-bs-ride="carousel" style="height: 400px;">
                                        <!-- Indicators -->
                                        <?php if (count($images) > 0): ?>
                                            <div class="carousel-indicators bg-dark bg-opacity-50 rounded p-1">
                                                <?php foreach ($images as $index => $image_url): ?>
                                                    <button type="button" data-bs-target="#carousel<?= $row['id'] ?>" data-bs-slide-to="<?= $index ?>"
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
                                            <button class="carousel-control-prev" type="button" data-bs-target="#carousel<?= $row['id'] ?>" data-bs-slide="prev">
                                                <i class="bi-caret-left-fill text-dark fs-1"></i>
                                            </button>
                                            <button class="carousel-control-next" type="button" data-bs-target="#carousel<?= $row['id'] ?>" data-bs-slide="next">
                                                <i class="bi-caret-right-fill text-dark fs-1"></i>
                                            </button>
                                        <?php endif; ?>

                                        <button class="btn btn-dark position-absolute top-0 end-0 m-2 z-3" onclick="enterFullscreen(this)">
                                            <i class="bi bi-arrows-fullscreen"></i>
                                        </button>

                                    </div>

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
                                <!-- Approve or deny buttons -->
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    
                                    <form action="admin_dashboard.php" method="POST" class="d-inline">
                                        <input type="hidden" name="product_id" value="<?= $row['id']; ?>">
                                        <button type="submit" name="action" value="approved" class="btn btn-success">Approve</button>
                                        <button type="submit" name="action" value="denied" class="btn btn-danger">Deny</button>
                                    </form>

                                                                        
                                </div>

                            </div>
                        </div>
                    </div>
                    
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    <!-- If no listings are pending -->
    <?php else: ?>
        <p class="text-muted">No pending listings to review.</p>
    <?php endif; ?>

    <!-- Logout button and manage users buttons -->
    <a href="logout.php" class="btn btn-danger mt-4">Logout</a>
    <a href="manage_users.php">
        <button class="btn btn-primary mt-4">
            Manage Users
        </button>
    </a>

</div>

<!-- Fullscreen script -->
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


        // Also remove the class on manual ESC press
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

<!-- Link to bootstrap js -->
<script src="bootstrap.bundle.min.js"></script>

</body>
</html>
