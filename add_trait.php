<?php

$dir = __DIR__ . '/app/Models/';
$files = scandir($dir);

foreach ($files as $file) {
    if (strpos($file, '.php') === false || $file === 'Company.php' || $file === 'User.php') continue;
    
    $path = $dir . $file;
    $content = file_get_contents($path);
    
    // Add use statement at the top if not there
    if (strpos($content, 'use App\Models\Traits\BelongsToCompany;') === false) {
        $content = str_replace('use Illuminate\Database\Eloquent\Model;', "use Illuminate\Database\Eloquent\Model;\nuse App\Models\Traits\BelongsToCompany;", $content);
    }

    // Add trait inside the class if not there
    if (strpos($content, 'use BelongsToCompany;') === false) {
        $content = preg_replace('/class (.*?) extends Model\n\{/', "class $1 extends Model\n{\n    use BelongsToCompany;\n", $content);
    }
    
    // Add unguarded
    if (strpos($content, 'protected $guarded = [];') === false) {
        $content = preg_replace('/class (.*?) extends Model\n\{\n    use BelongsToCompany;\n/', "class $1 extends Model\n{\n    use BelongsToCompany;\n\n    protected \$guarded = [];\n", $content);
    }

    file_put_contents($path, $content);
    echo "Updated $file\n";
}
