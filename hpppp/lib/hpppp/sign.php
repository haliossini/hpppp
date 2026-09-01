<?php
require_once __DIR__ . "/session.php";

function is_user_authenticated()
{
    if (isset($_SESSION["user"])) {
        $_session_var = get_session("user");
        if ($_session_var !== NULL) {
            return true;
        }
    }
}

function sign_in($id, $email)
{
    session_regenerate_id(true);
    set_session("user", ["id"=>$id, "email"=>$email], 28800);
}

function sign_up()
{

}

function sign_out()
{
    session_unset();
    session_destroy();
}

?>