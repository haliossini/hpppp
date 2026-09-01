<?php
require_once __DIR__ . "/session.php";

function add_message($message, $level)
{
    set_session("message", ["level" => $level, "message" => $message], 3600);
}

function show_message()
{
    $message = get_session("message");

    if ($message) {
        if (!(in_array($message["level"], ["info", "warning", "error", "success"]))) {
            $message["level"] = "info";
        }

        printf(
            '<div class="message message-%s">%s</div>',
            $message["level"],
            $message["message"]
        );
        unset($_SESSION["message"]);
    }
}

?>