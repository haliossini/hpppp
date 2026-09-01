<?php
function set_session($session_name, $value, $expire = NULL)
{
    $_SESSION[$session_name] = [
        "value" => $value,
        "expire" => $expire,
        "time_stamp" => time()
    ];
}
function get_session($session_name)
{
    if (isset($_SESSION[$session_name])) {
        $current_time = time();
        if ($_SESSION[$session_name]["expire"] !== NULL) {
            if (($current_time - $_SESSION[$session_name]["time_stamp"]) > $_SESSION[$session_name]["expire"]) {
                session_unset();
                session_destroy();
                return NULL;
            }
        }
        return $_SESSION[$session_name]["value"];
    }
    return NULL;
}

?>