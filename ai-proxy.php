<?php
// bataskode.com — AI Proxy (Gemini)
// SETTING SEKALI SAJA (HANYA ADMIN): upload ke public_html sejajar index.html,
// ganti PASTE_API_KEY_ANDA_DI_SINI dengan API Key Gemini Anda, ganti 123456
// dengan PIN admin Anda. Simpan. Selesai. Key tidak pernah dikirim ke browser.
$GEMINI_API_KEY = 'AQ.Ab8RN6I0dTLQoCeMPjGqWoLwA4dRNyjMDHG6x-W-WhzLDeVLJQ';
$ADMIN_PIN = '123456';
$DEFAULT_MODEL = 'gemini-3.5-flash-lite';
$FALLBACKS = ['gemini-3.5-flash-lite','gemini-3-flash','gemini-3.5-flash'];
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); echo json_encode(['error'=>'Gunakan POST']); exit; }
if ($GEMINI_API_KEY === '' || $GEMINI_API_KEY === 'PASTE_API_KEY_ANDA_DI_SINI') { http_response_code(500); echo json_encode(['error'=>'API Key belum di-setting di server. Hubungi admin.']); exit; }
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $in['action'] ?? 'chat';
if ($action === 'status') { echo json_encode(['ok'=>true,'model'=>$DEFAULT_MODEL]); exit; }
if ($action === 'models') {
  if (($in['pin'] ?? '') !== $ADMIN_PIN) { http_response_code(403); echo json_encode(['error'=>'PIN admin salah.']); exit; }
  $url = 'https://generativelanguage.googleapis.com/v1beta/models?key='.urlencode($GEMINI_API_KEY).'&pageSize=100';
  $r = @file_get_contents($url);
  if ($r === false) { http_response_code(502); echo json_encode(['error'=>'Gagal mengambil daftar model dari Google.']); exit; }
  echo $r; exit;
}
if ($action === 'chat') {
  $prompt = trim($in['prompt'] ?? '');
  $model  = preg_replace('/[^a-zA-Z0-9.\-_]/', '', $in['model'] ?? $DEFAULT_MODEL) ?: $DEFAULT_MODEL;
  if ($prompt === '') { http_response_code(400); echo json_encode(['error'=>'Prompt kosong.']); exit; }
  $try = array_values(array_unique(array_merge([$model], $FALLBACKS)));
  $last = null;
  foreach ($try as $m) {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'.urlencode($m).':generateContent?key='.urlencode($GEMINI_API_KEY);
    $body = json_encode(['contents'=>[['parts'=>[['text'=>$prompt]]]], 'generationConfig'=>['temperature'=>0.4,'responseMimeType'=>'application/json']]);
    $ctx = stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\n",'content'=>$body,'timeout'=>60,'ignore_errors'=>true]]);
    $resp = @file_get_contents($url, false, $ctx);
    $code = 0; if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $mm)) $code = (int)$mm[1];
    if ($code === 200 && $resp) { echo $resp; exit; }
    $last = ['code'=>$code,'body'=>$resp];
    if ($code !== 404 && $code !== 400) break;
  }
  http_response_code($last['code'] ?: 502);
  echo $last['body'] ?: json_encode(['error'=>'Gemini tidak merespons.']);
  exit;
}
http_response_code(400); echo json_encode(['error'=>'Aksi tidak dikenal.']);
