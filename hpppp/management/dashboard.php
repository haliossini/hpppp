<?php
require_once "../lib/hpppp/session_header.php";
require_once "../lib/hpppp/session.php";
require_once "../lib/hpppp/core.php";
require_once "../lib/hpppp/db.php";
require_once "../lib/hpppp/message.php";
require_once "../lib/hpppp/form.php";
require_once "../lib/hpppp/sign.php";

if (!is_user_authenticated()) {
    redirect(__FILE__, "");
}

$db_errors = array();
try {
    $conn = new Conn();
} catch (PDOException $e) {
    $db_errors[] = "Unexpected DB Error";
}
if (!$db_errors) {

    // check user permission
    try {
        $user_id = get_session("user")["id"];
        $admin_permissions = $conn->execute(
            "SELECT admin_permissions FROM user WHERE ID = :id;",
            ["id" => $user_id],
            "fetchColumn",
        );
        $admin_permissions = json_decode($admin_permissions, true);
        // echos($admin_permissions);
    } catch (PDOException $e) {
        $db_errors[] = "Unexpected DB Error";
    }

    if (!$admin_permissions["view"]) {
        redirect(__FILE__, "");
    }


    $table = null;
    $action = null;
    $id = null;
    if (isset($_GET["table"])) {
        $table = $_GET["table"];
    }
    if (isset($_GET["action"])) {
        $action = $_GET["action"];
    }
    if (isset($_GET["id"])) {
        $id = $_GET["id"];
    }

    // get tables name
    try {
        $tables = $conn->execute(
            "SHOW TABLES;",
            [],
            "fetchAll",
        );
    } catch (PDOException $e) {
        $db_errors[] = "Unexpected DB Error";
    }

    // view records
    if ($table && !$action) {
        try {
            $records = $conn->execute("SELECT COUNT(ID) AS total FROM $table", [], "fetch");
        } catch (Exception $e) {
            $db_errors[] = "Unexpected DB Error";
        }
        $limit = 5;
        $current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? $_GET['page'] : 1;
        $total_pages = ceil((int) $records["total"] / $limit);

        if ($current_page > $total_pages || $current_page < 1) {
            $current_page = 1;
        }

        $start = ($current_page - 1) * $limit;

        try {
            $records = $conn->execute(
                "SELECT * FROM $table ORDER BY ID DESC LIMIT $start, $limit",
                [],
                "fetchAll",
            );
        } catch (PDOException $e) {
            $db_errors[] = "Unexpected DB Error";
        }
    }

    if ($table && $action) {
        switch ($action) {
            // add record (first part)
            case 'add':
                try {
                    $schema = $conn->execute("DESCRIBE $table;", [], "fetchAll");
                } catch (PDOException $e) {
                    $db_errors[] = "Unexpected DB Error";
                }
                break;
            case 'delete':
                break;
            // edit record (first part)
            case 'edit':
                try {
                    $record = $conn->execute("SELECT * FROM $table WHERE ID=:id", ["id" => $id], "fetch");
                } catch (PDOException $e) {
                    $db_errors[] = "Unexpected DB Error";
                }
                break;
            default:
                break;
        }
    }
}

// search
if ($_SERVER['REQUEST_METHOD'] === "GET" && isset($_GET["search"])) {

    $limit = 5;
    $current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? $_GET['page'] : 1;
    $start = ($current_page - 1) * $limit;

    try {
        $search_results = array();
        $search_val = $_GET["search"];
        $search_tables = $conn->execute("SHOW tables;", [], "fetchAll");
        foreach ($search_tables as $_search_table) {
            foreach ($_search_table as $search_table) {
                $search_fields = $conn->execute("SHOW COLUMNS FROM $search_table", [], "fetchAll");
                foreach ($search_fields as $search_field) {
                    $sql = "SELECT * FROM $search_table WHERE " . $search_field["Field"] . " LIKE '%$search_val%'" . " LIMIT $start, $limit";
                    $search_result = $conn->execute($sql, [], "fetchAll");
                    if ($search_result) {
                        $search_results[$search_table] = $search_result;
                    }
                }
            }
        }
    } catch (PDOException $e) {
        $db_errors[] = "Unexpected DB Error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST["action"])) {
    // add record (main part)
    if ($_POST["action"] == "add") {
        try {
            $sql = "INSERT INTO " . $_POST["table"] . "(";
            foreach (array_keys($_POST) as $key) {
                if (in_array($key, ["action", "table", "old_id"])) {
                    continue;
                }
                $sql = $sql . $key . ", ";
            }
            $sql = substr($sql, 0, -2);
            $sql = $sql . ") VALUES (";
            foreach ($_POST as $key => $value) {
                if (in_array($key, ["action", "table", "old_id"])) {
                    continue;
                }
                if (!$value) {
                    if ($value == 0) {
                        $value = 0;
                    } else {
                        $value = '';
                    }
                }
                $sql = $sql . "'" . $value . "', ";
            }
            $sql = substr($sql, 0, -2);
            $sql = $sql . ");";

            $conn->execute($sql, [], "");
            add_message("Added Successfully", "success");

        } catch (PDOException $e) {
            $db_errors[] = "Unexpected DB Error";
        }
    }
    // delete record(s) (main part)
    if ($_POST["action"] == "delete") {
        try {
            $sql = "DELETE FROM " . $_POST["table"] . " WHERE ID in (";
            foreach ($_POST["select"] as $id) {
                $sql = $sql . $id . ", ";
            }
            $sql = substr($sql, 0, -2);
            $sql = $sql . ");";
            $conn->execute($sql, [], "");
            add_message("Deleted Successfully", "success");
        } catch (PDOException $e) {
            $db_errors[] = "Unexpected DB Error";
        }
    }
    // edit record (main part)
    if ($_POST["action"] == "edit") {
        try {
            $sql = "UPDATE " . $_POST["table"] . " SET ";
            foreach ($_POST as $key => $value) {
                if (in_array($key, ["action", "table", "old_id"])) {
                    continue;
                }
                if (!$value) {
                    if ($value == 0) {
                        $value = 0;
                    } else {
                        $value = '';
                    }
                }
                $sql = $sql . $key . "='" . $value . "', ";
            }
            $sql = substr($sql, 0, -2);
            $sql = $sql . " WHERE ID=" . $_POST["old_id"] . ";";
            $conn->execute($sql, [], "");
            add_message("Edited Successfully", "success");
        } catch (PDOException $e) {
            $db_errors[] = "Unexpected DB Error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include(load_template(__FILE__, "inc/head/head.php")); ?>
    <link rel="stylesheet" href="<?php statik(__FILE__, "styles/inc/message/message.css"); ?>">
    <link rel="stylesheet" href="<?php statik(__FILE__, "styles/management/dashboard/dashboard.css"); ?>">
    <title>DASHBOARD</title>
</head>

<body>
    <nav>
        <div class="logo">
            <a href="<?php echos($_SERVER["PHP_SELF"]); ?>">Dashboard</a>
        </div>
        <div class="hamburger" onclick="document.querySelector('.menu').classList.toggle('active')">
            <span></span>
            <span></span>
            <span></span>
        </div>
        <div class="menu">
            <?php // menu with search ?>
            <form class="search" action="<?php echos($_SERVER["PHP_SELF"]); ?>" method="get">
                <input type="text" name="search" placeholder="Search..." />
                <input type="submit" value="search">
            </form>
            <?php
            foreach ($tables as $tab) {
                foreach ($tab as $t) {
                    printf(
                        '<a href="%s?table=%s">%s</a>',
                        echos($_SERVER["PHP_SELF"], safe: true, print: false),
                        echodb($t),
                        echodb($t),
                    );
                }
            }
            ?>
        </div>
    </nav>

    <?php
    show_message();

    // show db errors
    if ($db_errors) {
        show_form_errors($db_errors);
    }

    // show tables name in first page
    if (!$table && !isset($_GET["search"])) {
        foreach ($tables as $tab) {
            foreach ($tab as $t) {
                printf(
                    '<div><h2><a href="%s?table=%s">%s</a></h2></div>',
                    echos($_SERVER["PHP_SELF"], safe: true, print: false),
                    echodb($t),
                    echodb($t),
                );

            }
        }
    }
    ?>

    <?php
    // show table records
    if ($table && !$action) {
        printf("<h2>$table</h2>");
    }
    ?>

    <div class="table-container">
        <form action="<?php echos($_SERVER["PHP_SELF"]); ?>" method="post">
            <?php
            printf(
                '<input type="hidden" name="action" value="delete">
                        <input type="hidden" name="table" value="%s">',
                echos($table, safe: true, print: false),
            );
            ?>
            <table id="dataTable">
                <thead>
                    <tr>
                        <?php
                        if (!$action) {
                            if ($table && $records) {
                                printf('<th>Select</th>');
                                if ($admin_permissions["edit"]) {
                                    printf('<th>Actions</th>');
                                }
                                $table_headers = array_keys($records[0]);
                                foreach ($table_headers as $table_header) {
                                    printf('<th>%s</th>', echodb($table_header));
                                }
                            }
                        }
                        ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($table && !$action) {
                        foreach ($records as $record) {
                            printf('<tr>');
                            printf('<td><input type="checkbox" name="select[]" value="%s"></td>', echodb($record["ID"]));
                            parse_str($_SERVER["QUERY_STRING"], $url_vars);
                            $url_vars["action"] = "edit";
                            $url_vars["id"] = $record["ID"];
                            $new_query = http_build_query($url_vars);
                            if ($admin_permissions["edit"]) {
                                printf('<td><button class="btn edit"><a href="?%s">Edit</a></button></td>', $new_query);
                            }
                            foreach ($record as $field) {
                                printf('<td>%s</td>', mb_substr(echodb($field), 0, 255, "UTF-8"));
                            }
                            printf('</tr>');
                        }
                    }
                    ?>
                </tbody>
            </table>
            <?php
            if ($table && !$action && $records && $admin_permissions["delete"]) {
                printf('<input class="btn delete" type="submit" value="delete" onclick="return confirm(\'Are you sure you want to delete selected records?\')">');
            }
            ?>
        </form>
    </div>

    <div class="pagination">
        <?php
        if ($table && !$action) {

            if ($total_pages) {
                parse_str($_SERVER["QUERY_STRING"], $url_vars);
                if ($current_page > 1) {
                    $url_vars['page'] = $current_page - 1;
                    $new_query = http_build_query($url_vars);
                    printf('<a href="?%s" class="prev">previous</a>', $new_query);
                }
                printf('<a href="" class="current">%s</a>', $current_page);
                if ($current_page < $total_pages) {
                    $url_vars['page'] = $current_page + 1;
                    $new_query = http_build_query($url_vars);
                    printf('<a href="?%s" class="next">next</a>', $new_query);
                }
            }
        }
        ?>
    </div>

    <?php
    // search
    if ($_SERVER['REQUEST_METHOD'] === "GET" && isset($_GET["search"])) {
        $search_results_keys = array_keys($search_results);
        printf("<h1>%s : %s</h1>", "Search Result for", echos($_GET["search"], safe: true, print: false));
        foreach ($search_results_keys as $table_name) {
            printf("<h2>%s</h2>", echodb($table_name));
            printf(
                '
                    <div class="table-container">
                        <form action="%s" method="post">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="table" value="%s">
                            <table id="dataTable">
                                <thead>
                                    <tr>',
                echos($_SERVER["PHP_SELF"], safe: true, print: false),
                echos($table_name, safe: true, print: false),
            );
            printf('<th>Select</th>');
            if ($admin_permissions["edit"]) {
                printf('<th>Actions</th>');
            }
            foreach (array_keys($search_results[$table_name][0]) as $column) {
                printf('<th>%s</th>', echodb($column));
            }
            printf(
                '
                        </tr>
                    </thead>
                <tbody>'
            );

            foreach ($search_results[$table_name] as $column) {
                printf('<tr>');
                printf('<td><input type="checkbox" name="select[]" value="%s"></td>', echodb($column["ID"]));
                parse_str($_SERVER["QUERY_STRING"], $url_vars);
                $url_vars["action"] = "edit";
                $url_vars["id"] = $column["ID"];
                $url_vars["table"] = $table_name;
                unset($url_vars["search"]);
                $new_query = http_build_query($url_vars);
                if ($admin_permissions["edit"]) {
                    printf('<td><button class="btn edit"><a href="?%s">Edit</a></button></td>', $new_query);
                }
                foreach ($column as $field) {
                    printf('<td>%s</td>', mb_substr(echodb($field), 0, 255, "UTF-8"));
                }
                printf('</tr>');
            }
            printf(
                '                
                        </tbody>
                    </table>'
            );
            if ($admin_permissions["delete"]) {
                printf('                    <input class="btn delete" type="submit" value="delete" onclick="return confirm(\'Are you sure you want to delete selected records?\')">');
            }
            printf('</form></div>');
        }

        printf('<div class="pagination">');
        if ($search_results) {
            parse_str($_SERVER["QUERY_STRING"], $url_vars);
            if ($current_page > 1) {
                $url_vars['page'] = $current_page - 1;
                $new_query = http_build_query($url_vars);
                printf('<a href="?%s" class="prev">previous</a>', $new_query);
            }
            printf('<a href="" class="current">%s</a>', $current_page);
            if ($current_page) {
                $url_vars['page'] = $current_page + 1;
                $new_query = http_build_query($url_vars);
                printf('<a href="?%s" class="next">next</a>', $new_query);
            }
        }
        printf('</div>');

    }
    ?>

    <?php
    // add (frontend)
    if ($table && !$action == "edit") {
        parse_str($_SERVER["QUERY_STRING"], $url_vars);
        $url_vars["action"] = "add";
        $new_url_vars = ["table" => $url_vars["table"], "action" => $url_vars["action"]];
        $new_query = http_build_query($new_url_vars);
        if ($admin_permissions["add"]) {
            printf('
            <div class="table-controls">
            <button class="btn add"><a href="?%s">Add</a></button>', $new_query);
            printf('</div>');
        }
    }
    ?>

    <?php // add (frontend) ?>
    <form class="action-form" action="<?php echos($_SERVER["PHP_SELF"]) ?>" method="post">
        <?php
        if ($table && $action == "add") {
            printf(
                '<input type="hidden" name="action" value="add">
                        <input type="hidden" name="table" value="%s">',
                echos($table, safe: true, print: false),
            );
            foreach ($schema as $field) {
                printf('
                    <div class="form-row">
                        <label for="%s">%s</label>
                        <textarea id="%s" name="%s"></textarea>
                    </div>
                    ',
                    echodb($field["Field"]),
                    echodb($field["Field"]),
                    echodb($field["Field"]),
                    echodb($field["Field"]),
                );
            }

            printf(
                '<div class="form-actions">
                        <button type="submit" class="btn save">Save</button>
                        <button type="reset" class="btn cancel">Cancel</button>
                    </div>'
            );
        }
        ?>
    </form>

    <?php // edit (frontend) ?>
    <form class="action-form" action="<?php echos($_SERVER["PHP_SELF"]) ?>" method="post">
        <?php
        if ($table && $action == "edit") {
            printf(
                '<input type="hidden" name="action" value="edit">
                        <input type="hidden" name="table" value="%s">
                        <input type="hidden" name="old_id" value="%s">',
                echos($table, safe: true, print: false),
                echos($record["ID"], safe: true, print: false),
            );
            foreach ($record as $column => $value) {
                printf('
                <div class="form-row">
                    <label for="%s">%s</label>',
                    echodb($column),
                    echodb($column),
                );
                $dt = "text";
                if ($value != null) {
                    if (strtotime($value) !== false) {
                        $dt = "datetime-local";
                    } else {
                        if (strlen($value) > 100) {
                            $dt = "textarea";
                        }
                    }
                }
                if ($dt != "textarea") {
                    printf(
                        '<input type="%s" id="%s" name="%s" value="%s">',
                        $dt,
                        echodb($column),
                        echodb($column),
                        echodb($value),
                    );

                } else {
                    printf(
                        '<textarea id="%s" name="%s">%s</textarea>',
                        echodb($column),
                        echodb($column),
                        echodb($value),
                    );
                }
                printf('</div>');
            }

            printf(
                '<div class="form-actions">
                        <button type="submit" class="btn save">Save</button>
                        <button type="reset" class="btn cancel">Cancel</button>
                    </div>'
            );
        }
        ?>
    </form>

</body>

</html>