<?php

$API = new ApiApp();
$API->action(function ($API, $request) {

    $result = [];
    $id = $_POST['id'] ?? $request['id'];

    if (isset($_FILES['file']['name'])) {
        $origin = $_FILES['file']['name'];
        $tmp = $_FILES['file']['tmp_name'];
        Image::transcript(Image::CATEGORY_TOPIC, $id, $tmp, $origin, false);

        $result['ok'] = true;
        $result['origin'] = $origin;
        $result['tmp'] = $tmp;

    }

    if (isset($request['delete_image_id'])) {
        $Image = Image::first($request['delete_image_id']);
        $Image->deleteImage();
    }

    $List = Image::where('category', Image::CATEGORY_TOPIC)
        ->where('rid', $id)
        ->all();

    foreach ($List as $item) $item->datalize();
    $result['List'] = $List;

    return $result;

});


