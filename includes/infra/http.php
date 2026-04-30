<?php
function exame_send_webhook(string $url, string $token, array $payload): void {
  wp_remote_post($url, [
    'timeout' => 15,
    'headers' => [
      'Content-Type'  => 'application/json; charset=utf-8',
      'Authorization' => 'Bearer ' . $token,
    ],
    'body' => wp_json_encode($payload),
  ]);
}
