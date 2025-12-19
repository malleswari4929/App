<?php
header("Content-Type: application/json");
require "db.php";

/* -----------------------------
   1️⃣ Read budget (₹)
----------------------------- */
$input = json_decode(file_get_contents("php://input"), true);
$budget = $input['budget'] ?? null;

if (!$budget || !is_numeric($budget)) {
    echo json_encode([
        "status" => "error",
        "message" => "Valid budget (in rupees) is required"
    ]);
    exit;
}

$budget = (int)$budget;

/* -----------------------------
   2️⃣ Get selected design
----------------------------- */
$q = $conn->query("
    SELECT selected_design
    FROM interior_requests
    ORDER BY id DESC
    LIMIT 1
");

$design_id = $q->fetch_assoc()['selected_design'] ?? null;

if (!$design_id) {
    echo json_encode([
        "status" => "error",
        "message" => "No design selected"
    ]);
    exit;
}

/* -----------------------------
   3️⃣ Get product_ids of design
----------------------------- */
$t = $conn->query("
    SELECT product_ids
    FROM interior_templates
    WHERE id = $design_id
");

$template = $t->fetch_assoc();
$product_ids = $template['product_ids'] ?? null;

if (!$product_ids) {
    echo json_encode([
        "status" => "error",
        "message" => "No products linked to this design"
    ]);
    exit;
}

/* -----------------------------
   4️⃣ Get DISTINCT categories
       of products in design
----------------------------- */
$catQuery = "
    SELECT DISTINCT category
    FROM interior_products
    WHERE FIND_IN_SET(id, ?)
";

$stmtCat = $conn->prepare($catQuery);
$stmtCat->bind_param("s", $product_ids);
$stmtCat->execute();
$categories = $stmtCat->get_result()->fetch_all(MYSQLI_ASSOC);

/* -----------------------------
   5️⃣ For EACH category,
       pick cheapest product
       under budget
----------------------------- */
$final_products = [];

foreach ($categories as $c) {
    $category = $c['category'];

    $stmt = $conn->prepare("
        SELECT product_name, category, price, product_url
        FROM interior_products
        WHERE category = ?
          AND price <= ?
        ORDER BY price ASC
        LIMIT 1
    ");
    $stmt->bind_param("si", $category, $budget);
    $stmt->execute();

    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $final_products[] = $res->fetch_assoc();
    }
}

/* -----------------------------
   6️⃣ Response
----------------------------- */
echo json_encode([
    "status" => "success",
    "design_id" => $design_id,
    "budget_rupees" => $budget,
    "products_count" => count($final_products),
    "products" => $final_products
]);
