<?php

include_once(__DIR__ . "/../../functions/functions.php");
include_once(base_path("functions/shop/get_categories.php"));
require(base_path("functions/utility/decrypt_token.php"));
require(base_path("functions/utility/create_unique_token.php"));
require(base_path("functions/utility/trigger_download.php"));

use Database\Database;
$db = new Database('orders');

$download_token = isset($paths[2]) ? $paths[2] : false;

if (!$download_token) exit("No Token");

$id = decryptUniqueToken($download_token);
if (!$id || !is_numeric($id)) exit("Invalid Token");
$id = (int)$id;
if ($id == 7787782550) {
    // force download 
    $order_no = isset($paths[3]) ? $paths[3] : false;
    if(!$order_no) exit("No Order Number");
    if ($order_no == 2026) {
        // Xmas 2026 gift
        $file_path = base_path(DOWNLOAD_PATH . XMAS_2026_DOWNLOAD);
        triggerDownload(XMAS_2026_DOWNLOAD, $file_path);
        exit();
    }
    $query = "SELECT Items.download
        FROM New_Orders
        JOIN New_Order_items ON New_Orders.order_id = New_Order_items.order_id
        JOIN Items ON New_Order_items.item_id = Items.item_id
        WHERE New_Orders.order_id = ?";
    $item = $db->query($query, [$order_no])->fetch();
    $file_path = base_path(DOWNLOAD_PATH . $item['download']);
    triggerDownload($item['download'], $file_path);
    exit();
}


try {
    $query = "SELECT Download_tokens.item_id, Download_tokens.downloaded
    FROM Download_tokens
    WHERE download_token_id = ?";
    $item = $db->query($query, [$id])->fetch();
} catch (PDOException $e) {
    error_log($e);
    echo "Database error with your download. Please contact info@unbelievabletruth.co.uk";
}
if (!isset($item) || !$item) exit("Invalid Token");

if ((int)$item['item_id'] === SINGLE_SHOP_ID) {
    $file_path = base_path(DOWNLOAD_PATH . SINGLE_DOWNLOAD_FILENAME);
    triggerDownload(SINGLE_DOWNLOAD_FILENAME, $file_path);
    $downloaded = (int)$item['downloaded']+1;
    if ($downloaded >= DOWNLOAD_LIMIT) {
        $query = "DELETE FROM Download_tokens WHERE download_token_id = ?";
        $params = [$id];
    } else {
        $query = "UPDATE Download_tokens SET downloaded = ? WHERE download_token_id = ?";
        $params = [$downloaded, $id];
    }
    $db->query($query, $params);
    exit();
}

try {
    $query = "SELECT
        Download_tokens.downloaded,
        Items.download AS download,
        Item_options.download AS option_download
    FROM
        Download_tokens
        JOIN Items ON Items.item_id = Download_tokens.item_id
        JOIN Item_options ON Item_options.item_option_id = Download_tokens.item_option_id
    WHERE
        download_token_id = ?
    AND
        downloaded < " . DOWNLOAD_LIMIT;
    $params = [(int)$id];
    $item = $db->query($query, $params)->fetch();
} catch (PDOException $e) {
    error_log($e);
    echo "Database error with your download. Please contact info@unbelievabletruth.co.uk";
}

if (isset($item['download'])) $filename = $item['download'];
if (isset($item['option_download'])) $filename = $item['option_download'];
if (!$filename) exit("Invalid Token");

$file_path = base_path(DOWNLOAD_PATH . $filename);

triggerDownload($filename, $file_path);

$item['downloaded']++;
if ($item['downloaded'] >= DOWNLOAD_LIMIT) {
    $query = "DELETE FROM Download_tokens WHERE download_token_id = ?";
    $params = [(int)$id];
} else {
    $query = "UPDATE Download_tokens SET downloaded = ? WHERE download_token_id = ?";
    $params = [$item['downloaded'], (int)$id];
}

try {
    $db->query($query, $params);
} catch (PDOException $e) {
    error_log($e);
    echo "Database error.";
}
