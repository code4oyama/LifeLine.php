<?php
/**
 * さくらインターネットレンタルサーバー用
 * 避難所データ取得API
 * 
 * 使用方法:
 * GET https://your-sakura-server.sakura.ne.jp/api/shelters.php
 */

// CORS設定（AndroidアプリからのAPIアクセスを許可）
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// OPTIONSリクエストの処理（プリフライトリクエスト）
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// エラーレポートを抑制（本番環境用）
error_reporting(0);
ini_set('display_errors', 0);

try {
    // GETリクエストのみ受け付け
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode([
            'status' => 'error',
            'message' => 'Method not allowed'
        ]);
        exit();
    }

    // CSVファイルから避難所データを読み込み
    $shelters = [];
    $csvFile = __DIR__ . '/data/092011_evacuation_space_shiftjis.csv';
    
    if (file_exists($csvFile)) {
        try {
            // Shift_JISエンコーディングのCSVファイルを読み込み
            $csvContent = file_get_contents($csvFile);
            if ($csvContent === false) {
                throw new Exception('CSVファイルの読み込みに失敗しました');
            }
            
            $csvContent = mb_convert_encoding($csvContent, 'UTF-8', 'SJIS-win');
            
            // CSVデータを行ごとに分割
            $lines = explode("\n", $csvContent);
            $header = null;
            $successCount = 0;
            
            foreach ($lines as $lineIndex => $line) {
                if (empty(trim($line))) continue;
                
                // CSVを解析（カンマ区切り、ダブルクォート考慮）
                $columns = str_getcsv($line);
                
                if ($lineIndex === 0) {
                    // ヘッダー行を保存
                    $header = $columns;
                    continue;
                }
                
                if (count($columns) >= 26) { // 最低限必要な列数をチェック
                    $shelter = [
                        'id' => !empty($columns[0]) ? (int)$columns[0] : $successCount + 1, // NO
                        'name' => $columns[1], // 名称
                        'name_kana' => $columns[2], // 名称_カナ
                        'address' => $columns[3], // 住所
                        'address_detail' => $columns[4], // 方書
                        'latitude' => !empty($columns[5]) ? (float)$columns[5] : 0.0, // 緯度
                        'longitude' => !empty($columns[6]) ? (float)$columns[6] : 0.0, // 経度
                        'elevation' => $columns[7], // 標高
                        'phone' => $columns[8], // 電話番号
                        'extension' => $columns[9], // 内線番号
                        'city_code' => $columns[10], // 市区町村コード
                        'prefecture' => $columns[11], // 都道府県名
                        'city' => $columns[12], // 市区町村名
                        'disaster_types' => [
                            'flood' => !empty($columns[13]) && $columns[13] === '1', // 災害種別_洪水
                            'landslide' => !empty($columns[14]) && $columns[14] === '1', // 災害種別_崖崩れ、土石流及び地滑り
                            'storm_surge' => !empty($columns[15]) && $columns[15] === '1', // 災害種別_高潮
                            'earthquake' => !empty($columns[16]) && $columns[16] === '1', // 災害種別_地震
                            'tsunami' => !empty($columns[17]) && $columns[17] === '1', // 災害種別_津波
                            'fire' => !empty($columns[18]) && $columns[18] === '1', // 災害種別_大規模な火事
                            'flooding' => !empty($columns[19]) && $columns[19] === '1', // 災害種別_内水氾濫
                            'volcano' => !empty($columns[20]) && $columns[20] === '1' // 災害種別_火山現象
                        ],
                        'duplicate_evacuation_site' => !empty($columns[21]) && $columns[21] === '1', // 指定避難所との重複
                        'capacity' => !empty($columns[22]) ? $columns[22] : null, // 想定収容人数
                        'target_community' => $columns[23], // 対象となる町会・自治会
                        'url' => $columns[24], // URL
                        'remarks' => $columns[25] // 備考
                    ];
                    
                    $shelters[] = $shelter;
                    $successCount++;
                }
            }
        } catch (Exception $e) {
            // CSVファイルの読み込みでエラーが発生した場合のログ
            error_log('CSVファイル読み込みエラー: ' . $e->getMessage());
        }
    }
    
    // CSVファイルが見つからないか、データが取得できない場合のフォールバック
    if (empty($shelters)) {
        $shelters = [
            [
                'id' => 1,
                'name' => '市立第一小学校',
                'name_kana' => 'シリツダイイチショウガッコウ',
                'address' => '東京都港区芝公園4-2-8',
                'address_detail' => '',
                'latitude' => 35.6762,
                'longitude' => 139.6503,
                'elevation' => '',
                'phone' => '03-1234-5678',
                'extension' => '',
                'city_code' => '13103',
                'prefecture' => '東京都',
                'city' => '港区',
                'disaster_types' => [
                    'flood' => true,
                    'landslide' => false,
                    'storm_surge' => false,
                    'earthquake' => true,
                    'tsunami' => false,
                    'fire' => false,
                    'flooding' => true,
                    'volcano' => false
                ],
                'duplicate_evacuation_site' => true,
                'capacity' => '500',
                'target_community' => '',
                'url' => '',
                'remarks' => 'サンプルデータ'
            ]
        ];
    }

    // レスポンスデータの構築
    $response = [
        'status' => 'success',
        'shelters' => $shelters,
        'count' => count($shelters),
        'timestamp' => date('Y-m-d H:i:s')
    ];

    // JSON形式でレスポンスを返す
    echo json_encode($response, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    // エラーが発生した場合
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Internal server error',
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
}
?>
