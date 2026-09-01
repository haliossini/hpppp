<?php

class Conn
{
    private $db_conf;
    private $pdo;
    private $stmt;
    private $fields;
    function __construct()
    {
        $this->db_conf = self::db_cfg();
        $this->pdo = new PDO($this->db_conf["DSN"], $this->db_conf['username'], $this->db_conf['password'], $this->db_conf['PDO_OPTIONS']);
    }

    function __destruct()
    {
        $this->pdo = null;
    }

    // Forward calls to PDO
    public function __call($method, $args)
    {
        if (method_exists($this->pdo, $method)) {
            return call_user_func_array([$this->pdo, $method], $args);
        }
        throw new BadMethodCallException("Method $method does not exist");
    }

    function db_cfg()
    {
        $DB_CONFIG = get_config();

        $DSN = $DB_CONFIG["db"]["db"] . ":host=" . $DB_CONFIG["db"]["host"] . ";dbname=" . $DB_CONFIG["db"]["dbname"] . ";charset=" . $DB_CONFIG["db"]["charset"];

        $PDO_OPTIONS = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        return [
            "DSN" => $DSN,
            "PDO_OPTIONS" => $PDO_OPTIONS,
            "username" => $DB_CONFIG["db"]["user"],
            "password" => $DB_CONFIG["db"]["password"],
        ];
    }

    public function execute($sql, $params, $fetch_mode)
    {
        $this->stmt = $this->pdo->prepare($sql);
        $this->stmt->execute($params);
        switch ($fetch_mode) {
            case 'fetch':
                $this->fields = $this->stmt->fetch();
                break;
            case 'fetchAll':
                $this->fields = $this->stmt->fetchAll();
                break;
            case 'fetchColumn':
                $this->fields = $this->stmt->fetchColumn();
                break;
            default:
                $this->fields = "";
                break;
        }
        return $this->fields;
    }

}

function echodb($input)
{
    if ($input) {
        return htmlspecialchars($input, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    return "";
}


?>