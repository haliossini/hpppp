<?php
function get_config($cfg_file = "config.ini")
{
    static $config = null;
    static $last_mod = null;

    $dir = dirname(__DIR__, 2);
    $file = $dir . DIRECTORY_SEPARATOR . "cfg" . DIRECTORY_SEPARATOR . $cfg_file;
    $current_mod = filemtime($file);

    if ($config === null || $last_mod !== $current_mod) {
        $config = parse_ini_file($file, true);
        $last_mod = $current_mod;
    }

    return $config;
}

function echos($input, $safe = true, $print = true)
{
    if ($print) {
        if ($safe) {
            if (is_array($input) || is_object($input)) {
                echo '<pre>' . htmlspecialchars(print_r($input, true), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
            } else {
                echo htmlspecialchars((string) $input, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
        } else {
            if (is_array($input) || is_object($input)) {
                echo '<pre>' . print_r($input) . '</pre>';
            } else {
                echo $input;
            }
        }
    } else {
        if ($safe) {
            if (is_array($input) || is_object($input)) {
                return '<pre>' . htmlspecialchars(print_r($input, true), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
            } else {
                return htmlspecialchars((string) $input, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
        } else {
            if (is_array($input) || is_object($input)) {
                return '<pre>' . print_r($input) . '</pre>';
            } else {
                return $input;
            }
        }
    }
}

function root_dir($__file__)
{
    $root_dir_ini = get_config();

    $os = "root_dir_linux";
    if (stripos(PHP_OS, 'WIN') === 0) {
        $os = "root_dir_win";
    }

    $root_dir = array();

    foreach ($root_dir_ini[$os] as $itm) {
        $root_dir[] = $itm;
    }

    $current_dir = dirname($__file__);

    $path = [];
    foreach (explode(DIRECTORY_SEPARATOR, $current_dir) as $k => $v) {
        if (ord($v) != 0) {
            $path[] = $v;
        }
    }

    $fin_path = "";
    foreach (array_diff_assoc($path, $root_dir) as $itm) {
        $fin_path .= ".." . DIRECTORY_SEPARATOR;
    }

    return $fin_path;
}

function statik($__file__, $path, $echo=1)
{
    $static_root = get_config();
    $static_root = $static_root["path"]["static_root"];
    if (!$echo)
    {
        return root_dir($__file__) . $static_root . $path;
    }
    echo root_dir($__file__) . $static_root . $path;
}

function load_template($__file__, $path)
{
    $templates_root = get_config();
    $templates_root = $templates_root["path"]["templates_root"];
    return root_dir($__file__) . $templates_root . $path;
}

function redirect($__file__, $path)
{
    $full_path = root_dir($__file__) . $path;
    header("Location: $full_path", true, 301);
    exit();
}
?>