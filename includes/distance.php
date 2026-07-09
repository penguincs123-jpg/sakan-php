<?php
/**
 * حساب المسافة بين نقطتين باستخدام Haversine Formula
 */

/**
 * يحسب المسافة بالكيلومترات بين نقطتين جغرافيتين
 */
function haversine_distance(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $R = 6371; // نصف قطر الأرض بالكيلومترات
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);

    $a = sin($dLat / 2) * sin($dLat / 2)
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
       * sin($dLng / 2) * sin($dLng / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($R * $c, 2);
}

/**
 * يُقدّر وقت المشي والسيارة بناءً على المسافة بالكيلومترات
 * سرعة المشي: 5 كم/ساعة | سرعة السيارة: 30 كم/ساعة (داخل المدينة)
 */
function estimate_times(float $km): array
{
    $walkMinutes  = (int) ceil(($km / 5) * 60);
    $driveMinutes = (int) ceil(($km / 30) * 60);

    return [
        'walk'  => $walkMinutes < 60
            ? "{$walkMinutes} دقيقة مشياً"
            : round($walkMinutes / 60, 1) . " ساعة مشياً",
        'drive' => $driveMinutes < 60
            ? "{$driveMinutes} دقيقة بالسيارة"
            : round($driveMinutes / 60, 1) . " ساعة بالسيارة",
        'walk_minutes'  => $walkMinutes,
        'drive_minutes' => $driveMinutes,
    ];
}

/**
 * يُنسّق المسافة للعرض (مثال: 1.8 كم أو 350 متر)
 */
function format_distance(float $km): string
{
    if ($km < 1) {
        return (int) ($km * 1000) . ' متر';
    }
    return number_format($km, 1) . ' كم';
}

/**
 * ترميز العنوان الجغرافي تلقائياً باستخدام OpenStreetMap Nominatim API
 */
function geocode_address(string $address): ?array
{
    if (empty(trim($address))) {
        return null;
    }
    
    $addressEncoded = urlencode($address . ", Egypt"); // لتسهيل البحث داخل مصر
    $url = "https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" . $addressEncoded;
    
    $opts = [
        "http" => [
            "header" => "User-Agent: StudentSakanGeocodingHelper/1.0 (studentsakan@domain.com)\r\n"
        ]
    ];
    $context = stream_context_create($opts);
    $response = @file_get_contents($url, false, $context);
    
    if ($response) {
        $data = json_decode($response, true);
        if (!empty($data[0])) {
            return [
                'lat' => (float)$data[0]['lat'],
                'lng' => (float)$data[0]['lon']
            ];
        }
    }
    return null;
}
