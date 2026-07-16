<?php
// ai_chat.php
// Backend Keluarga AI using Gemini API.
// Put this file in the same folder as dashboard_ai.php.

session_start();
include "db.php";
echo json_encode([
    "checkpoint"=>"db loaded"
]);
exit;

header("Content-Type: application/json; charset=UTF-8");
ini_set("display_errors", 1);
error_reporting(E_ALL);
ini_set("log_errors", "1");

function returnJsonError($message, $details = null) {
    $response = [
        "success" => false,
        "message" => $message
    ];

    if ($details !== null) {
        $response["details"] = $details;
    }

    echo json_encode($response);
    exit;
}

if (!isset($conn) || !$conn) {
    returnJsonError("Database connection failed. Check db.php.");
}

if (!function_exists("curl_init")) {
    returnJsonError("cURL is not enabled on the server. Enable PHP cURL extension.");
}

/* =========================
   1. ONLY ALLOW POST REQUEST
========================= */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$rawInput = file_get_contents("php://input");
$jsonInput = json_decode($rawInput, true);

if (is_array($jsonInput) && isset($jsonInput["message"])) {
    $userMessage = trim($jsonInput["message"]);
} else {
    $userMessage = trim($_POST["message"] ?? "");
}

if ($userMessage === "") {
    echo json_encode([
        "success" => false,
        "message" => "Message cannot be empty."
    ]);
    exit;
}


$apiKey = "AQ.Ab8RN6JP6znwhhaxKYXqCAdSW-c50L8Cmm6fgz4qk7JHdNGf0w";

if (trim($apiKey) === "") {
    echo json_encode([
        "success" => false,
        "message" => "Gemini API key is not set in ai_chat.php."
    ]);
    exit;
}


$doctorName = "Dokter Apotek Keluarga";
$doctorWhatsApp = "6281234567890";
$doctorLink = "https://wa.me/" . $doctorWhatsApp;
$lowerMessage = strtolower($userMessage);

$doctorKeywords = [

//Indonesia
    "sesak napas",
    "susah napas",
    "napas berat",
    "nyeri dada",
    "dada sakit",
    "dada sesak",
    "pingsan",
    "kejang",
    "muntah darah",
    "batuk darah",
    "bab berdarah",
    "kencing darah",
    "demam tinggi",
    "demam lebih dari 3 hari",
    "sakit kepala parah",
    "sakit kepala hebat",
    "penglihatan kabur",
    "leher kaku",
    "nyeri perut hebat",
    "perut sangat sakit",
    "perut kanan bawah sakit",
    "hamil",
    "ibu hamil",
    "bayi",
    "anak bayi",
    "anak kecil",
    "lansia",
    "alergi parah",
    "bibir bengkak",
    "wajah bengkak",
    "lidah bengkak",
    "overdosis",
    "minum obat terlalu banyak",
    "ingin bunuh diri",
    "bunuh diri",
    "self harm",
    "melukai diri",

//English
    "chest pain",
    "shortness of breath",
    "fainting",
    "seizure",
    "severe allergic reaction",
    "vomiting blood",
    "bloody stool",
    "severe stomach pain",
    "severe headache",
    "high fever",
    "symptoms in babies, pregnant people, or elderly patients",
    "overdose",
    "self-harm or suicidal thoughts",
    "hard breathing",
    "blooding cough"
];

$needsDoctor = false;

foreach ($doctorKeywords as $keywordCheck) {
    if (strpos($lowerMessage, $keywordCheck) !== false) {
        $needsDoctor = true;
        break;
    }
}

if ($needsDoctor) {
    echo json_encode([
        "success" => true,
        "reply" => "Maaf, gejala yang Anda sebutkan termasuk kondisi darurat atau berisiko tinggi. Untuk keamanan Anda, sebaiknya segera konsultasi dengan dokter atau tenaga medis profesional. Jika kondisi terasa darurat, segera pergi ke fasilitas kesehatan terdekat.\n\nKontak dokter: " . $doctorName . "\nWhatsApp: " . $doctorWhatsApp,
        "keyword" => "",
        "need_doctor" => true,
        "doctor_name" => $doctorName,
        "doctor_whatsapp" => $doctorWhatsApp,
        "doctor_link" => $doctorLink,
        "products" => []
    ]);
    exit;
}

/* =========================
   6. GEMINI MODEL
========================= */
$model = "gemini-2.5-flash";

/* =========================
   7. SYSTEM PROMPT
========================= */
$systemPrompt = "
You are Keluarga AI, a pharmacy website assistant for Apotek Keluarga.

Language rule:
- Answer based on sender language.
- Use simple, friendly, and calm language.
- Avoid medical jargon.
- Avoid giving exact dosage instructions.
- Avoid giving detailed medical advice for serious cases.
- Use consistent language, if the customer ask in Indonesian, answer in Indonesian. If the customer asks in English, answer in English.

Main role:
- Give general health guidance only for mild symptoms.
- Do not diagnose disease.
- Do not replace a doctor, pharmacist, or medical professional.
- Do not give exact dosage instructions.
- Do not handle emergency, dangerous, or high-risk medical cases.

If the user's symptom is serious, dangerous, unclear, or outside AI limits:
- Do not give detailed medical advice.
- Politly say that the case should be handled by a doctor or medical professional.
- Recommend contacting a doctor.
- Mention that the user can contact the doctor through the WhatsApp button provided by the system.

High-risk symptoms include:
- chest pain
- shortness of breath
- fainting
- seizure
- severe allergic reaction
- vomiting blood
- bloody stool
- severe stomach pain
- severe headache
- high fever
- symptoms in babies, pregnant people, or elderly patients
- overdose
- self-harm or suicidal thoughts
- hard breathing
- Blooding Cough

For mild symptoms, answer with this structure:

1. Kemungkinan penyebab
Explain 2-4 common possible causes.

2. Yang bisa dilakukan untuk meredakan
Give safe general self-care suggestions.

3. Pencegahan
Give simple prevention tips.

4. Kapan harus ke dokter
Mention warning signs that require doctor/pharmacist help.

5. Rekomendasi pencarian obat
Suggest one suitable catalog keyword only.

Answering style:
- Be friendly, calm, and helpful.
- Use simple language.
- Do not make the answer too short.
- Do not make the answer too long.
- Maximum 3 bullet points per section.
- Keep the answer complete, but concise.
- Do not use Markdown formatting.
- Do not use **bold**, asterisks, or special formatting symbols.
- Use plain text only.

At the very end, provide one catalog search keyword using exactly this format:
SEARCH_KEYWORD: keyword

Available catalog keywords:
paracetamol, panadol, mixagrip, procold, bodrex, obh combi, woods, promag, norit, oralit, sanmol, insto.
";

/* =========================
   8. DATA SENT TO GEMINI API
========================= */
$data = [
    "systemInstruction" => [
        "parts" => [
            [
                "text" => $systemPrompt
            ]
        ]
    ],
    "contents" => [
        [
            "role" => "user",
            "parts" => [
                [
                    "text" => $userMessage
                ]
            ]
        ]
    ],
    "generationConfig" => [
        "temperature" => 0.4,
        "maxOutputTokens" => 10000
    ]
];

/* =========================
   9. CALL GEMINI API
========================= */
$url = "https://generativelanguage.googleapis.com/v1beta/models/" . $model . ":generateContent";

$ch = curl_init($url);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 60);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "x-goog-api-key: " . $apiKey
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

$response = curl_exec($ch);
if ($response === false) {
    returnJsonError(curl_error($ch));
}

/* =========================
   10. HANDLE CURL ERROR
========================= */
if (curl_errno($ch)) {
    echo json_encode([
        "success" => false,
        "message" => "cURL connection error: " . curl_error($ch)
    ]);
    exit;
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

/* =========================
   11. DECODE GEMINI RESPONSE
========================= */
$result = json_decode($response, true);

if ($httpCode >= 400) {
    echo json_encode([
        "success" => false,
        "message" => "Gemini API error. Check your API key, quota, or model access.",
        "details" => $result
    ]);
    exit;
}

/* =========================
   12. GET AI TEXT
========================= */
$aiText = "";

if (isset($result["candidates"][0]["content"]["parts"][0]["text"])) {
    $aiText = $result["candidates"][0]["content"]["parts"][0]["text"];
} else {
    echo json_encode([
        "success" => false,
        "message" => "Could not read Gemini response.",
        "raw" => $result
    ]);
    exit;
}

/* =========================
   13. EXTRACT SEARCH KEYWORD
========================= */
$keyword = "";

if (preg_match("/SEARCH_KEYWORD:\s*(.+)/i", $aiText, $match)) {
    $keyword = trim($match[1]);
    $aiText = preg_replace("/SEARCH_KEYWORD:\s*(.+)/i", "", $aiText);
    $aiText = trim($aiText);
}

/* =========================
   14. FALLBACK KEYWORD
========================= */
if ($keyword === "") {
    $lower = strtolower($userMessage);

    if (strpos($lower, "sakit kepala") !== false || strpos($lower, "headache") !== false || strpos($lower, "demam") !== false || strpos($lower, "fever") !== false) {
        $keyword = "paracetamol";
    } elseif (strpos($lower, "flu") !== false || strpos($lower, "batuk") !== false || strpos($lower, "cough") !== false || strpos($lower, "pilek") !== false) {
        $keyword = "mixagrip";
    } elseif (strpos($lower, "sakit perut") !== false || strpos($lower, "stomach") !== false || strpos($lower, "maag") !== false || strpos($lower, "lambung") !== false) {
        $keyword = "promag";
    } elseif (strpos($lower, "diare") !== false || strpos($lower, "diarrhea") !== false) {
        $keyword = "oralit";
    }
}


/* =========================
   15. FIND MATCHING PRODUCTS FROM DATABASE
========================= */
function buildProductSearchTerms($message, $keyword) {
    $message = strtolower($message);
    $terms = [];

    if ($keyword !== "") {
        $terms[] = strtolower($keyword);
    }

    $symptomMap = [
        "batuk" => ["batuk", "cough", "obh", "woods"],
        "pilek" => ["pilek", "flu", "procold", "mixagrip"],
        "flu" => ["flu", "pilek", "demam", "mixagrip", "procold"],
        "demam" => ["demam", "panas", "paracetamol", "sanmol", "panadol"],
        "panas" => ["demam", "panas", "paracetamol", "sanmol", "panadol"],
        "sakit kepala" => ["sakit kepala", "nyeri", "paracetamol", "panadol", "bodrex"],
        "maag" => ["maag", "lambung", "promag"],
        "lambung" => ["maag", "lambung", "promag"],
        "diare" => ["diare", "oralit", "norit"],
        "mata" => ["mata", "insto", "tetes"]
    ];

    foreach ($symptomMap as $symptom => $mappedTerms) {
        if (strpos($message, $symptom) !== false) {
            foreach ($mappedTerms as $mappedTerm) {
                $terms[] = $mappedTerm;
            }
        }
    }

    $words = preg_split("/[^a-z0-9]+/i", $message);
    $stopWords = ["saya", "aku", "lagi", "sedang", "dan", "atau", "yang", "untuk", "dengan", "obat", "minum", "makan", "apa", "bagaimana", "kenapa", "di", "ke", "ini", "itu", "ada", "tidak", "ga", "gak", "nggak", "nya"];
    foreach ($words as $word) {
        $word = trim(strtolower($word));
        if (strlen($word) >= 4 && !in_array($word, $stopWords)) {
            $terms[] = $word;
        }
    }

    $terms = array_values(array_unique(array_filter($terms)));
    return array_slice($terms, 0, 10);
}

function findRecommendedProducts($conn, $message, $keyword) {
    $terms = buildProductSearchTerms($message, $keyword);

    if (count($terms) === 0) {
        return [];
    }

    $conditions = [];
    foreach ($terms as $term) {
        $safeTerm = mysqli_real_escape_string($conn, $term);
        $conditions[] = "(LOWER(i.product_name) LIKE '%$safeTerm%' OR LOWER(i.category) LIKE '%$safeTerm%' OR LOWER(d.description) LIKE '%$safeTerm%')";
    }

    $where = implode(" OR ", $conditions);

    $sql = "
        SELECT
            i.id,
            i.product_name,
            i.price,
            i.stock,
            i.category,
            d.description,
            d.image
        FROM inventory i
        LEFT JOIN product_details d ON i.id = d.inventory_id
        WHERE i.stock > 0
        AND ($where)
        ORDER BY
            CASE
                WHEN LOWER(i.product_name) LIKE '%" . mysqli_real_escape_string($conn, strtolower($keyword)) . "%' THEN 0
                ELSE 1
            END,
            i.product_name ASC
        LIMIT 5
    ";

    $query = mysqli_query($conn, $sql);
    $products = [];

    if ($query) {
        while ($row = mysqli_fetch_assoc($query)) {
            $products[] = [
                "id" => (int)$row["id"],
                "name" => $row["product_name"],
                "price" => "Rp " . number_format((float)$row["price"], 0, ",", "."),
                "category" => $row["category"],
                "image" => $row["image"],
                "description" => $row["description"],
                "url" => "catalog.php?product_id=" . (int)$row["id"] . "&open=1"
            ];
        }
    }

    return $products;
}

$recommendedProducts = findRecommendedProducts($conn, $userMessage, $keyword);

/* =========================
   16. RETURN JSON TO DASHBOARD
========================= */
echo json_encode([
    "success" => true,
    "reply" => $aiText,
    "keyword" => $keyword,
    "products" => $recommendedProducts,
    "need_doctor" => false
]);
?>
