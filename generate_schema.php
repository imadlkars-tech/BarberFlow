<?php

$migrationsDir = __DIR__ . '/database/migrations/';
$modelsDir = __DIR__ . '/app/Models/';

if (!is_dir($migrationsDir)) mkdir($migrationsDir, 0777, true);
if (!is_dir($modelsDir)) mkdir($modelsDir, 0777, true);

$tables = [
    'barbers' => [
        'user_id' => 'foreignId',
        'bio' => 'text',
        'experience_years' => 'integer',
        'rating' => 'decimal:2,1:default(0.0)',
    ],
    'locations' => [
        'address' => 'string',
        'city' => 'string',
        'state' => 'string',
        'zip_code' => 'string',
        'latitude' => 'decimal:10,8',
        'longitude' => 'decimal:11,8',
    ],
    'barber_shops' => [
        'barber_id' => 'foreignId',
        'location_id' => 'foreignId',
        'name' => 'string',
        'description' => 'text:nullable',
        'contact_email' => 'string',
        'contact_phone' => 'string',
        'logo_url' => 'string:nullable',
    ],
    'hairstyles' => [
        'name' => 'string',
        'description' => 'text',
        'image_url' => 'string',
        'face_shapes_suited' => 'json', // stores ['Oval', 'Round']
        'hair_type_suited' => 'json',
        'popularity_score' => 'integer:default(0)',
        'estimated_price' => 'decimal:8,2',
    ],
    'reservations' => [
        'user_id' => 'foreignId',
        'barber_id' => 'foreignId',
        'hairstyle_id' => 'foreignId:nullable',
        'reservation_date' => 'date',
        'start_time' => 'time',
        'end_time' => 'time',
        'status' => 'string:default("pending")', // pending, confirmed, cancelled, completed
        'total_price' => 'decimal:8,2',
        'qr_code' => 'string:nullable',
    ],
    'schedules' => [
        'barber_id' => 'foreignId',
        'day_of_week' => 'integer', // 0-6
        'start_time' => 'time',
        'end_time' => 'time',
        'is_available' => 'boolean:default(true)',
    ],
    'payments' => [
        'reservation_id' => 'foreignId',
        'user_id' => 'foreignId',
        'amount' => 'decimal:8,2',
        'provider' => 'string', // stripe, paypal
        'transaction_id' => 'string',
        'status' => 'string:default("pending")', // pending, completed, failed
    ],
    'reviews' => [
        'user_id' => 'foreignId',
        'barber_id' => 'foreignId',
        'reservation_id' => 'foreignId:nullable',
        'rating' => 'integer',
        'comment' => 'text:nullable',
    ],
    'notifications' => [
        'user_id' => 'foreignId',
        'title' => 'string',
        'message' => 'text',
        'is_read' => 'boolean:default(false)',
    ],
    'favorites' => [
        'user_id' => 'foreignId',
        'hairstyle_id' => 'foreignId',
    ],
    'subscriptions' => [
        'user_id' => 'foreignId',
        'plan_name' => 'string',
        'price' => 'decimal:8,2',
        'start_date' => 'timestamp',
        'end_date' => 'timestamp',
        'status' => 'string:default("active")',
    ],
    'loyalty_points' => [
        'user_id' => 'foreignId',
        'points' => 'integer:default(0)',
    ],
    'ai_analyses' => [
        'user_id' => 'foreignId',
        'image_url' => 'string',
        'detected_face_shape' => 'string',
        'recommended_hairstyles' => 'json',
    ]
];

$timestamp = 100000;

foreach ($tables as $table => $columns) {
    $className = str_replace(' ', '', ucwords(str_replace('_', ' ', $table)));
    $modelName = substr($className, 0, -1); // Singularize roughly
    if ($modelName == 'Aianalyse') $modelName = 'AiAnalysis';
    if ($modelName == 'Favorit') $modelName = 'Favorite';
    if ($table == 'ai_analyses') $modelName = 'AiAnalysis';

    // 1. Generate Migration
    $ts = date('Y_m_d_') . str_pad($timestamp, 6, '0', STR_PAD_LEFT);
    $timestamp++;
    $migrationFile = $migrationsDir . $ts . "_create_{$table}_table.php";

    $colsStr = "\$table->id();\n";
    foreach ($columns as $name => $typeDef) {
        $parts = explode(':', $typeDef);
        $type = $parts[0];
        $modifiers = array_slice($parts, 1);
        
        $colLine = "            \$table->$type('$name')";
        foreach ($modifiers as $mod) {
            if (strpos($mod, '(') !== false) {
                $colLine .= "->$mod";
            } else {
                if ($type == 'decimal') {
                    $colLine .= ", $mod";
                } else {
                    $colLine .= "->$mod()";
                }
            }
        }
        $colsStr .= $colLine . ";\n";
    }
    $colsStr .= "            \$table->timestamps();";

    $migrationContent = "<?php\n\nuse Illuminate\\Database\\Migrations\\Migration;\nuse Illuminate\\Database\\Schema\\Blueprint;\nuse Illuminate\\Support\\Facades\\Schema;\n\nreturn new class extends Migration\n{\n    public function up(): void\n    {\n        Schema::create('$table', function (Blueprint \$table) {\n            $colsStr\n        });\n    }\n\n    public function down(): void\n    {\n        Schema::dropIfExists('$table');\n    }\n};\n";
    file_put_contents($migrationFile, $migrationContent);

    // 2. Generate Model
    $modelFile = $modelsDir . $modelName . '.php';
    $modelContent = "<?php\n\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Factories\\HasFactory;\nuse Illuminate\\Database\\Eloquent\\Model;\n\nclass $modelName extends Model\n{\n    use HasFactory;\n\n    protected \$guarded = [];\n}\n";
    file_put_contents($modelFile, $modelContent);
    echo "Created $table\n";
}
echo "Done.\n";
