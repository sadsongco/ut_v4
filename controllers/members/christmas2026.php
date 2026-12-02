<?php

require_once(__DIR__ . "/../../functions/functions.php");
global $auth;

if (!$auth->isLoggedIn()) header("Location: /members");

use Database\Database;
$db = new Database('orders');

define("AUDIOFILENAME", "lefttoright_xmas");

$audio_path = "/serve/members/audio/" . AUDIOFILENAME . "/mp3";

echo $this->renderer->render('members/xmas',[
    "path"=>$audio_path . "/inline",
    "download"=>$audio_path,
    "logged_in"=>$auth->isLoggedIn(),
    "stylesheets"=>["shop", "accordion"]
]);