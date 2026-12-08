<?php
/**
 * Compatibility test for the exact non-regex OCMOD operations used by this module.
 * Run against an unmodified OpenCart upload directory with a disposable MariaDB database.
 */
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) { return false; }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
function must($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function same($expected, $actual, $message) {
    must($expected === $actual, $message . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
}
function lint($file) {
    $out = array();
    $status = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $out, $status);
    must($status === 0, implode("\n", $out));
}
$root = dirname(__DIR__);
$upstream = $argv[1] ?? '';
must(is_dir($upstream), 'Pass an upstream OpenCart upload directory');
$xml = simplexml_load_file($root . '/install.xml', 'SimpleXMLElement', LIBXML_NONET);
must($xml !== false, 'Invalid install.xml');
$target = sys_get_temp_dir() . '/probg-category-test-' . bin2hex(random_bytes(6));
must(mkdir($target, 0700), 'Could not create temporary directory');
$expected = array(
    'admin/controller/catalog/category.php' => array(1, 8, 1, 1, 1),
    'admin/model/catalog/category.php' => array(1, 1),
    'admin/view/template/catalog/category_list.twig' => array(1)
);
$generated = array();
foreach ($xml->file as $file) {
    $path = (string)$file['path'];
    must(isset($expected[$path]), 'Unexpected OCMOD file ' . $path);
    must(!isset($generated[$path]), 'Duplicate OCMOD file ' . $path);
    $source = file_get_contents($upstream . '/' . $path);
    $counts = array();
    foreach ($file->operation as $operation) {
        $search = trim((string)$operation->search);
        $add = (string)$operation->add;
        $position = (string)$operation->add['position'];
        // Match OpenCart's default line-based, case-insensitive OCMOD search.
        // Fail closed on unsupported operation attributes instead of silently approximating them.
        must((string)$operation['error'] === 'abort', 'Expected abort on missing anchor');
        must((string)$operation->search['regex'] === '' && (string)$operation->search['index'] === '' &&
             (string)$operation->search['trim'] === '' && (string)$operation->add['offset'] === '' &&
             (string)$operation->add['trim'] === '', 'Unsupported operation attributes');
        must($search !== '' && strpos($search, "\n") === false, 'Expected one-line search');
        $count = 0;
        $lines = explode("\n", $source);
        foreach ($lines as &$line) {
            if (stripos($line, $search) === false) { continue; }
            ++$count;
            if ($position === 'before') {
                $line = $add . "\n" . $line;
            } elseif ($position === 'after') {
                $line .= "\n" . $add;
            } elseif ($position === 'replace') {
                $line = str_replace($search, $add, $line);
            } else {
                throw new RuntimeException('Unsupported position ' . $position);
            }
        }
        unset($line);
        must($count > 0, 'Missing anchor in ' . $path . ': ' . $search);
        $counts[] = $count;
        $source = implode("\n", $lines);
    }
    same($expected[$path], $counts, 'OCMOD match counts for ' . $path);
    $destination = $target . '/' . basename($path);
    // Controller and model share a basename, so use separate filenames.
    $destination = $target . '/' . str_replace('/', '-', $path);
    file_put_contents($destination, $source);
    $generated[$path] = $destination;
    if (substr($path, -4) === '.php') { lint($destination); }
    echo 'OCMOD PASS: ' . $path . ' (' . implode(', ', $counts) . ")\n";
}
same(array_keys($expected), array_keys($generated), 'Modified file list');
$template = file_get_contents($generated['admin/view/template/catalog/category_list.twig']);
same(1, substr_count($template, 'id="probg-category-filter"'), 'Filter form count');
must(strpos($template, 'id="probg-category-filter"') < strpos($template, 'id="form-category">'), 'Filter precedes category form');
must(strpos($template, '</form>', strpos($template, 'id="probg-category-filter"')) < strpos($template, 'id="form-category">'), 'Forms must not be nested');
foreach (array('name="route" value="catalog/category"', 'name="user_token"', 'name="probg_category_name"', 'name="sort"', 'name="order"', '{{ probg_category_reset }}') as $marker) {
    must(strpos($template, $marker) !== false, 'Missing template marker: ' . $marker);
}
foreach (array('en-gb', 'bg', 'bg-bg') as $locale) {
    $languageFile = $root . '/upload/admin/language/' . $locale . '/extension/module/probg_category_filter.php';
    lint($languageFile);
    $_ = array();
    require $languageFile;
    foreach (array('label', 'placeholder', 'apply', 'clear') as $key) {
        must(!empty($_['probg_category_filter_' . $key]), 'Missing translation: ' . $locale . '/' . $key);
    }
}
echo "Template structure and language files PASS\n";

// Isolated OpenCart registry substitutes; the modified controller/model and upstream Pagination are real code.
class Model { public $db; public $config; }
class Controller {
    public $load, $language, $document, $model_catalog_category, $request, $session, $url, $config, $response;
}
class TestConfig {
    public $languageId = 1;
    public function get($key) {
        return $key === 'config_language_id' ? $this->languageId : ($key === 'config_limit_admin' ? 2 : null);
    }
}
class TestDatabase {
    private $connection;
    public function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli('127.0.0.1', 'oc_test', 'oc_test', 'oc_test', (int)(getenv('OC_DB_PORT') ?: 3306));
        $this->connection->set_charset('utf8mb4');
    }
    public function escape($value) { return $this->connection->real_escape_string($value); }
    public function query($sql) {
        $result = $this->connection->query($sql);
        if ($result === true) { return true; }
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
        return (object)array('rows' => $rows, 'row' => $rows[0] ?? array(), 'num_rows' => count($rows));
    }
}
class TestLanguage {
    public function get($key) { return $key === 'text_pagination' ? 'Showing %d to %d of %d (%d Pages)' : $key; }
}
class TestLoad {
    public $data;
    public function language($route) {}
    public function controller($route) { return ''; }
    public function view($route, $data) {
        same('catalog/category_list', $route, 'View route');
        $this->data = $data;
        return '';
    }
}
class TestUrl {
    public function link($route, $query = '', $secure = false) { return 'index.php?route=' . $route . '&' . $query; }
}
class TestResponse { public function setOutput($output) {} }
define('DB_PREFIX', 'oc_');
require $generated['admin/model/catalog/category.php'];
require $generated['admin/controller/catalog/category.php'];
require $upstream . '/system/library/pagination.php';

$db = new TestDatabase();
$db->query('DROP TABLE IF EXISTS oc_category_path, oc_category_description, oc_category');
$db->query('CREATE TABLE oc_category (category_id INT PRIMARY KEY, parent_id INT NOT NULL, sort_order INT NOT NULL)');
$db->query('CREATE TABLE oc_category_path (category_id INT NOT NULL, path_id INT NOT NULL, level INT NOT NULL, PRIMARY KEY (category_id, path_id))');
$db->query('CREATE TABLE oc_category_description (category_id INT NOT NULL, language_id INT NOT NULL, name VARCHAR(255) NOT NULL, PRIMARY KEY(category_id, language_id)) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$db->query('INSERT INTO oc_category VALUES (1,0,1),(2,1,2),(3,1,3),(4,0,4),(5,0,5),(6,0,6),(7,0,7)');
$db->query('INSERT INTO oc_category_path VALUES (1,1,0),(2,1,0),(2,2,1),(3,1,0),(3,3,1),(4,4,0),(5,5,0),(6,6,0),(7,7,0)');
$names = array(1=>'Shoes',2=>'Men',3=>'Kids',4=>'50% sale',5=>'A_B',6=>"O'Reilly & Co",7=>'Clothing');
foreach ($names as $id => $name) {
    $db->query("INSERT INTO oc_category_description VALUES (" . $id . ",1,'" . $db->escape($name) . "')");
}
$db->query("INSERT INTO oc_category_description VALUES (1,2,'Обувки'),(2,2,'Мъжки'),(3,2,'Детски')");
$config = new TestConfig();
$model = new ModelCatalogCategory();
$model->db = $db;
$model->config = $config;
function ids($rows) { return array_map(function ($row) { return (int)$row['category_id']; }, $rows); }
function searchCategories($model, $name, $extra = array()) {
    return $model->getCategories(array_merge(array('probg_category_name'=>$name, 'sort'=>'sort_order', 'order'=>'ASC'), $extra));
}
same(array(1,2,3), ids(searchCategories($model, 'hoes')), 'Partial ancestor search');
same(array(2), ids(searchCategories($model, 'Men')), 'Child name search');
same(array(4), ids(searchCategories($model, '%')), 'Literal percent');
same(array(5), ids(searchCategories($model, '_')), 'Literal underscore');
same(array(6), ids(searchCategories($model, "O'Reilly & Co")), 'Quote and ampersand');
same(array(), ids(searchCategories($model, "' OR 1=1 -- ")), 'SQL injection-like input remains literal');
same(array(), ids(searchCategories($model, 'missing')), 'No results');
same(3, searchCategories($model, 'Shoes', array('probg_category_count'=>true, 'start'=>0, 'limit'=>1)), 'Filtered total independent of pagination');
same(array(3), ids(searchCategories($model, 'Shoes', array('start'=>2, 'limit'=>2))), 'Second page');
same(array(3,2,1), ids(searchCategories($model, 'Shoes', array('order'=>'DESC'))), 'Descending order');
same(array(1,2,3,4,5,6,7), ids(searchCategories($model, '')), 'No filter');
same(array(2), ids($model->getCategories(array('filter_name'=>'Men'))), 'Native autocomplete filter unchanged');
$config->languageId = 2;
same(array(1,2,3), ids(searchCategories($model, 'бувки')), 'Cyrillic and language isolation');
same(array(), ids(searchCategories($model, 'Shoes')), 'No match in other language');
$config->languageId = 1;
echo "MariaDB model tests PASS\n";

$controller = new ControllerCatalogCategory();
$controller->config = $config;
$controller->model_catalog_category = $model;
$controller->load = new TestLoad();
$controller->language = new TestLanguage();
$controller->request = (object)array('get'=>array(), 'post'=>array());
$controller->session = (object)array('data'=>array('user_token'=>'test-token'));
$controller->url = new TestUrl();
$controller->response = new TestResponse();
$method = new ReflectionMethod($controller, 'getList');
$method->setAccessible(true);
function getListData($controller, $method, $get) {
    $controller->request->get = $get;
    $method->invoke($controller);
    return $controller->load->data;
}
$data = getListData($controller, $method, array('probg_category_name'=>'Shoes', 'sort'=>'sort_order', 'order'=>'ASC', 'page'=>1));
same(array(1,2), ids($data['categories']), 'Controller first page');
same('Showing 1 to 2 of 3 (2 Pages)', $data['results'], 'Controller filtered count');
foreach (array($data['add'], $data['delete'], $data['repair'], $data['sort_name'], $data['sort_sort_order'], $data['categories'][0]['edit'], $data['pagination']) as $url) {
    must(strpos($url, 'probg_category_name=Shoes') !== false, 'Filter lost in URL: ' . $url);
}
must(strpos($data['probg_category_reset'], 'probg_category_name') === false, 'Reset clears filter');
$data = getListData($controller, $method, array('probg_category_name'=>'Shoes', 'sort'=>'sort_order', 'page'=>99));
same(array(3), ids($data['categories']), 'Out-of-range page clamped');
$data = getListData($controller, $method, array('probg_category_name'=>'missing', 'page'=>4));
same(array(), $data['categories'], 'Controller no results');
same('Showing 0 to 0 of 0 (0 Pages)', $data['results'], 'Empty result pagination');
$data = getListData($controller, $method, array('probg_category_name'=>' O&#039;Reilly &amp; Co '));
same(array(6), ids($data['categories']), 'Decoded and trimmed request');
must(strpos($data['categories'][0]['edit'], 'probg_category_name=O%27Reilly%20%26%20Co') !== false, 'URL encoding');
$data = getListData($controller, $method, array('probg_category_name'=>array('invalid'), 'sort'=>'sort_order'));
same('', $data['probg_category_name'], 'Non-string input ignored');
same(array(1,2), ids($data['categories']), 'Unfiltered list still works');
echo "Controller tests PASS\n";
echo "COMPATIBILITY PASS\n";
