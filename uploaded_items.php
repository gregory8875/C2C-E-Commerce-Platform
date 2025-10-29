<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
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

$user_id = $_SESSION['user_id'];

//update product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    // Sanitize and validate inputs
    $product_id = intval($_POST['product_id']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category = trim($_POST['category']);
    $location_name = trim($_POST['location_name'] ?? '');
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);

    // Basic validation (you can add more)
    if ($title !== '' && $description !== '' && $price >= 0) {
        // Update product, but force status to 'pending'
        $updateSql = "UPDATE products SET title = ?, description = ?, price = ?, category = ?, location_name = ?, latitude = ?, longitude = ?, status = 'pending' WHERE id = ? AND user_id = ?";
        $stmtUpdate = $conn->prepare($updateSql);
        $stmtUpdate->bind_param('ssdssddii', $title, $description, $price, $category, $location_name, $latitude, $longitude, $product_id, $user_id);

        if ($stmtUpdate->execute()) {
            // Redirect to prevent form resubmission
            header('Location: uploaded_items.php?msg=updated');
            exit;
        } else {
            $error = "Failed to update product.";
        }
    } else {
        $error = "Please fill in all required fields correctly.";
    }
}

//delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $product_id = intval($_POST['product_id']);
    $user_id = $_SESSION['user_id']; // ensure session is started!

    // Delete related images from product_images table
    $deleteImagesSql = "DELETE FROM product_images WHERE product_id = ?";
    $stmtDeleteImages = $conn->prepare($deleteImagesSql);
    $stmtDeleteImages->bind_param('i', $product_id);
    $stmtDeleteImages->execute();
    $stmtDeleteImages->close();

    // Delete the product from products table
    $deleteProductSql = "DELETE FROM products WHERE id = ? AND user_id = ?";
    $stmtDeleteProduct = $conn->prepare($deleteProductSql);
    $stmtDeleteProduct->bind_param('ii', $product_id, $user_id);

    if ($stmtDeleteProduct->execute()) {
        if ($stmtDeleteProduct->affected_rows > 0) {
            echo "<script>alert('Product and its images deleted successfully'); window.location.href='uploaded_items.php';</script>";
            exit;
        } else {
            echo "Nothing was deleted. Check if product ID and user ID match.";
        }
    } else {
        echo "Error deleting product: " . $stmtDeleteProduct->error;
    }

    $stmtDeleteProduct->close();
}

// Fetch user's products
$sql = "SELECT id, title, description, price, category, created_at, location_name, latitude, longitude, status 
        FROM products 
        WHERE user_id = ? ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$products = $stmt->get_result();

// Helper: Get first image url for a product
function getFirstProductImage($conn, $product_id) {
    $imgSql = "SELECT image_url FROM product_images WHERE product_id = ? LIMIT 1";
    $stmtImg = $conn->prepare($imgSql);
    $stmtImg->bind_param('i', $product_id);
    $stmtImg->execute();
    $res = $stmtImg->get_result();
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        return $row['image_url'];
    }
    return null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>My Uploaded Items</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <style>
        /* Thumbnail image size */
        .product-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }
        #editMap {
            height: 300px;
        }
    </style>
</head>
<body>
<div class="container my-4">
    <h2 class="mb-4">My Uploaded Items</h2>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($products->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-primary">
                    <tr>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Price (R)</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Created At</th>
                        <th>Status</th>
                        <th>Coordinates</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $products->fetch_assoc()):
                        $image_url = getFirstProductImage($conn, $row['id']);
                        $status = $row['status'];
                        $badgeClass = match($status) {
                            'approved' => 'bg-success',
                            'pending' => 'bg-warning text-dark',
                            'denied' => 'bg-danger',
                            default => 'bg-secondary'
                        };
                    ?>
                    <tr>
                        <td>
                            <?php if ($image_url): ?>
                                <img src="<?php echo htmlspecialchars($image_url); ?>" alt="Product Image" class="product-thumb" />
                            <?php else: ?>
                                <span class="text-muted">No Image</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                        <td style="max-width: 300px;"><?php echo htmlspecialchars($row['description']); ?></td>
                        <td><?php echo number_format($row['price'], 2); ?></td>
                        <td><?php echo htmlspecialchars($row['category'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($row['location_name'] ?? ''); ?></td>
                        <td><?php echo date('d M Y, H:i', strtotime($row['created_at'])); ?></td>
                        <td><span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst($status); ?></span></td>
                        <td>
                            <?php 
                            echo ($row['latitude'] && $row['longitude']) ? 
                                htmlspecialchars($row['latitude']) . ', ' . htmlspecialchars($row['longitude']) : '-'; 
                            ?>
                        </td>
                        <td>
                            <button 
                                class="btn btn-sm btn-primary mb-1" 
                                data-bs-toggle="modal" 
                                data-bs-target="#editModal" 
                                data-id="<?php echo $row['id']; ?>"
                                data-title="<?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?>"
                                data-description="<?php echo htmlspecialchars($row['description'], ENT_QUOTES); ?>"
                                data-price="<?php echo $row['price']; ?>"
                                data-category="<?php echo htmlspecialchars($row['category'], ENT_QUOTES); ?>"
                                data-location="<?php echo htmlspecialchars($row['location_name'], ENT_QUOTES); ?>"
                                data-status="<?php echo $row['status']; ?>"
                                data-latitude="<?php echo $row['latitude']; ?>"
                                data-longitude="<?php echo $row['longitude']; ?>"
                            >Edit</button>
                            <button 
                                class="btn btn-sm btn-danger mb-1" 
                                data-bs-toggle="modal" 
                                data-bs-target="#deleteModal" 
                                data-id="<?php echo $row['id']; ?>"
                                data-title="<?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?>"
                            >Delete</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">You have not uploaded any items yet.</div>
    <?php endif; ?>

    <a href="index.php" class="btn btn-secondary mt-3">Back to Dashboard</a>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="uploaded_items.php" id="editForm">
        <div class="modal-header">
          <h5 class="modal-title" id="editModalLabel">Edit Product</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="product_id" id="editProductId" />
            <div class="mb-3">
                <label for="editTitle" class="form-label">Title</label>
                <input type="text" name="title" id="editTitle" class="form-control" required />
            </div>
            <div class="mb-3">
                <label for="editDescription" class="form-label">Description</label>
                <textarea name="description" id="editDescription" class="form-control" rows="3" required></textarea>
            </div>
            <div class="mb-3">
                <label for="editPrice" class="form-label">Price (R)</label>
                <input type="number" name="price" id="editPrice" class="form-control" step="0.01" min="0" required />
            </div>
            <div class="mb-3">
                <label for="editCategory" class="form-label">Category</label>
                <input type="text" name="category" id="editCategory" class="form-control" />
            </div>
            <div class="mb-3">
                <label for="editLocationName" class="form-label">Location Name</label>
                <input type="text" name="location_name" id="editLocationName" class="form-control" />
            </div>

            <div class="mb-3">
                <label class="form-label">Set Location Coordinates</label>
                <div id="editMap"></div>
                <small class="form-text text-muted">Drag the marker or click on the map to update coordinates.</small>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="editLatitude" class="form-label">Latitude</label>
                    <input type="text" name="latitude" id="editLatitude" class="form-control" readonly />
                </div>
                <div class="col-md-6 mb-3">
                    <label for="editLongitude" class="form-label">Longitude</label>
                    <input type="text" name="longitude" id="editLongitude" class="form-control" readonly />
                </div>
            </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="update_product" class="btn btn-primary">Save changes</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="uploaded_items.php">
        <div class="modal-header">
          <h5 class="modal-title" id="deleteModalLabel">Delete Product</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="product_id" id="deleteProductId" />
          <p>Are you sure you want to delete the product: <strong id="deleteProductTitle"></strong>?</p>
          <p class="text-danger">This action cannot be undone, and all associated images will also be deleted.</p>
        </div>
        <div class="modal-footer">
          <button type="submit" name="delete_product" class="btn btn-danger">Yes, Delete</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
    // Variables for map and marker
    let editMap, editMarker;

    // Initialize Leaflet map when modal shown
    const editModal = document.getElementById('editModal');
    editModal.addEventListener('shown.bs.modal', function () {
        if (!editMap) {
            editMap = L.map('editMap').setView([0, 0], 2);

            // OpenStreetMap tile layer
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(editMap);

            // Create draggable marker
            editMarker = L.marker([0, 0], {draggable:true}).addTo(editMap);

            // On marker drag end, update lat/lng inputs
            editMarker.on('dragend', function(e) {
                const pos = e.target.getLatLng();
                document.getElementById('editLatitude').value = pos.lat.toFixed(6);
                document.getElementById('editLongitude').value = pos.lng.toFixed(6);
            });

            // On map click, move marker and update inputs
            editMap.on('click', function(e) {
                editMarker.setLatLng(e.latlng);
                document.getElementById('editLatitude').value = e.latlng.lat.toFixed(6);
                document.getElementById('editLongitude').value = e.latlng.lng.toFixed(6);
            });
        }
    });

    // Populate Edit Modal fields when Edit button clicked
    const editModalElement = document.getElementById('editModal');
    editModalElement.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;

        const id = button.getAttribute('data-id');
        const title = button.getAttribute('data-title');
        const description = button.getAttribute('data-description');
        const price = button.getAttribute('data-price');
        const category = button.getAttribute('data-category');
        const location = button.getAttribute('data-location');
        const status = button.getAttribute('data-status');
        const latitude = parseFloat(button.getAttribute('data-latitude'));
        const longitude = parseFloat(button.getAttribute('data-longitude'));

        document.getElementById('editProductId').value = id;
        document.getElementById('editTitle').value = title;
        document.getElementById('editDescription').value = description;
        document.getElementById('editPrice').value = price;
        document.getElementById('editCategory').value = category;
        document.getElementById('editLocationName').value = location;
        document.getElementById('editStatus').value = status;

        // Set map view and marker position
        if (!isNaN(latitude) && !isNaN(longitude) && (latitude !== 0 || longitude !== 0)) {
            editMap.setView([latitude, longitude], 13);
            editMarker.setLatLng([latitude, longitude]);
            document.getElementById('editLatitude').value = latitude.toFixed(6);
            document.getElementById('editLongitude').value = longitude.toFixed(6);
        } else {
            // Default position if no coords
            editMap.setView([0, 0], 2);
            editMarker.setLatLng([0, 0]);
            document.getElementById('editLatitude').value = '';
            document.getElementById('editLongitude').value = '';
        }
    });

    // Populate Delete Modal fields when Delete button clicked
    const deleteModalElement = document.getElementById('deleteModal');
    deleteModalElement.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const id = button.getAttribute('data-id');
        const title = button.getAttribute('data-title');

        document.getElementById('deleteProductId').value = id;
        document.getElementById('deleteProductTitle').textContent = title;
    });
</script>
</body>
</html>
