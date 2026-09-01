<?php

function csrf_token()
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    echo "<input type=\"hidden\" name=\"csrf_token\" value=\"" . $_SESSION["csrf_token"] . "\" required>";
}

function check_form_validation($rules)
{
    $form_errors = array();
    $cleaned_data = array();
    $fields = array_keys($rules);

    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $form_errors[] = "Invalid CSRF Token";
    }

    $req_fields = array_keys(array_filter(
        $rules,
        fn($field) =>
        !empty($field['rules']['required'])
    ));
    foreach ($req_fields as $req) {
        if (!array_key_exists($req, $_POST)) {
            $form_errors[] = $req . " : " . "this field is required";
        }
    }

    foreach ($fields as $k) {
        if (!array_key_exists($k, $rules) && !(($k == "csrf_token") || ($k == "submit"))) {
            $form_errors[] = "Invalid Form";
        }
        if ($k == "submit") {
            continue;
        }

        $value = (trim($_POST[$k]) ?? "");
        $cleaned_data[$k] = $value;
        if ($value == "" && $rules[$k]["rules"]["required"]) {
            $form_errors[] = $k . " : " . $rules[$k]["err"]["required"];
        } else {
            switch ($rules[$k]["dt"]) {
                case "text": {
                    if (!is_string($_POST[$k])) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["dt"];
                    }
                    if (strlen($_POST[$k]) < $rules[$k]["rules"]["minlength"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["minlength"];
                    }
                    if (strlen($_POST[$k]) > $rules[$k]["rules"]["maxlength"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["maxlength"];
                    }
                    break;
                }
                case "password": {
                    if (strlen($_POST[$k]) < $rules[$k]["rules"]["minlength"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["minlength"];
                    }
                    if (strlen($_POST[$k]) > $rules[$k]["rules"]["maxlength"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["maxlength"];
                    }
                    break;
                }
                case "email": {
                    if (strlen($_POST[$k]) < $rules[$k]["rules"]["minlength"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["minlength"];
                    }
                    if (strlen($_POST[$k]) > $rules[$k]["rules"]["maxlength"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["maxlength"];
                    }
                    if (!filter_var($_POST[$k], FILTER_VALIDATE_EMAIL)) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["dt"];
                    } else {
                        $cleaned_data[$k] = filter_var($_POST[$k], FILTER_SANITIZE_EMAIL);
                    }
                    break;
                }
                case "number": {
                    if (!filter_var($_POST[$k], FILTER_VALIDATE_INT)) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["dt"];
                    } else {
                        $cleaned_data[$k] = filter_var($_POST[$k], FILTER_SANITIZE_NUMBER_INT);
                    }
                    $number = (int) $_POST[$k];
                    if ($number < $rules[$k]["rules"]["min"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["min"];
                    }
                    if ($number > $rules[$k]["rules"]["max"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["max"];
                    }
                    break;
                }
                case "float": {
                    if (!filter_var($_POST[$k], FILTER_VALIDATE_FLOAT)) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["dt"];
                    } else {
                        $cleaned_data[$k] = filter_var($_POST[$k], FILTER_SANITIZE_NUMBER_FLOAT);
                    }
                    $number = (float) $_POST[$k];
                    if ($number < $rules[$k]["rules"]["min"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["min"];
                    }
                    if ($number > $rules[$k]["rules"]["max"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["max"];
                    }
                    break;
                }
                case "date": {
                    $date = DateTime::createFromFormat('Y-m-d', $_POST[$k]);
                    if (!$date || $date->format('Y-m-d') !== $_POST[$k]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["dt"];
                    }
                    break;
                }
                case "time": {
                    $time = DateTime::createFromFormat('H:i', $_POST[$k]);
                    if (!$time || $time->format('H:i') !== $_POST[$k]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["dt"];
                    }
                    break;
                }
                case "textarea": {
                    if (strlen($_POST[$k]) < $rules[$k]["rules"]["minlength"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["minlength"];
                    }
                    if (strlen($_POST[$k]) > $rules[$k]["rules"]["maxlength"]) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["maxlength"];
                    }
                    break;
                }
                case "radio": {
                    if (!in_array($_POST[$k], $rules[$k]["rules"]["allowed"], true)) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["allowed"];
                    }
                    break;
                }
                case "select": {
                    if (!in_array($_POST[$k], $rules[$k]["rules"]["allowed"], true)) {
                        $form_errors[] = $k . " : " . $rules[$k]["err"]["allowed"];
                    }
                    break;
                }
                default: {
                    break;
                }
            }
        }
    }
    return [
        "cleaned_data" => $cleaned_data,
        "form_errors" => $form_errors,
    ];
}

function check_file_validation($rules)
{
    $file_errors = array();
    // $cleaned_files = array();
    $fields = array_keys($rules);

    $req_fields = array_keys(array_filter(
        $rules,
        fn($field) =>
        !empty($field['rules']['required'])
    ));
    foreach ($req_fields as $req) {
        if (!array_key_exists($req, $_FILES)) {
            $file_errors[] = $req . " : " . "this field is required";
        }
    }

    foreach ($fields as $k) {
        if (!array_key_exists($k, $rules)) {
            $file_errors[] = "Invalid Form";
        }

        if ((!isset($_FILES[$k]['error']) || $_FILES[$k]['error'] !== UPLOAD_ERR_OK)) {
            if ($rules[$k]["rules"]["required"]) {
                $file_errors[] = "Upload Error";
            } else {
                continue;
            }
        }

        $safe_name = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', basename($_FILES[$k]["name"]));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES[$k]["tmp_name"]);
        $ext = strtolower(pathinfo($safe_name, PATHINFO_EXTENSION));

        if (!in_array($ext, $rules[$k]["rules"]["ALLOWED_EXT"])) {
            $file_errors[] = $k . ":" . $rules[$k]["err"]["ALLOWED_EXT"];
        }
        if (!in_array($mime, $rules[$k]["rules"]["ALLOWED_MIME"])) {
            $file_errors[] = $k . ":" . $rules[$k]["err"]["ALLOWED_MIME"];
        }
        if ($_FILES[$k]["size"] > $rules[$k]["rules"]["MAX_FILE_SIZE"]) {
            $file_errors[] = $k . ":" . $rules[$k]["err"]["MAX_FILE_SIZE"];
        }
    }

    return [
        "file_errors" => $file_errors,
        // "cleaned_files" => $cleaned_files,
        // "fields" => $fields,
    ];
}

function upload_files($rules)
{
    $file_errors = array();
    $uploaded_files = array();
    $files = array_keys($rules);

    foreach ($files as $k) {
        if ($_FILES[$k]['error'] == 0) {
            $safe_name = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', basename($_FILES[$k]["name"]));
            $new_name = sha1_file($_FILES[$k]['tmp_name']) . '.' . pathinfo($safe_name, PATHINFO_EXTENSION);
            $target_path = $rules[$k]["rules"]["UPLOAD_ROOT"] . $new_name;
            $uploaded_files[$k] = str_replace("../", "", $target_path);

            if (!move_uploaded_file($_FILES[$k]['tmp_name'], $target_path)) {
                $file_errors[] = "Failed to Move File";
            }
        }
    }
    return [
        "file_errors" => $file_errors,
        "uploaded_files" => $uploaded_files,
    ];
}

function show_form_errors($errors)
{
    foreach ($errors as $err) {
        printf(
            '<div class="message message-error">%s</div>',
            $err
        );
    }
}

function show_uploaded_files($files)
{
    foreach ($files as $file) {
       printf(
            '<div class="message message-error">%s</div>',
            $file
        );
    }
}

?>