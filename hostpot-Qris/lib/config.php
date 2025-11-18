<?php
// === TRIPAY CONFIG ===
const TRIPAY_MERCHANT_CODE = 'Txxxxx';
const TRIPAY_API_KEY       = 'your_tripay_api_key';
const TRIPAY_PRIVATE_KEY   = 'your_tripay_private_key';
const TRIPAY_BASE          = 'https://tripay.co.id/api-sandbox'; // atau production
const CALLBACK_URL         = 'https://your-public-domain/hotspot-qris/api/callback_tripay.php';

// === HOTSPOT & AUTO-LOGIN ===
const HOTSPOT_HOST       = 'http://hotspot.local';
const HOTSPOT_LOGIN_PATH = '/login';

// === MIKROTIK REST (RouterOS v7) ===
const MT_BASE_URL = 'https://10.100.1.1';
const MT_USER     = 'test';
const MT_PASS     = '1234';

// === WHATSAPP ADMIN (opsional) ===
const ADMIN_WA = '62811125170';

// === SECURITY ===
const INTERNAL_TOKEN = 'changeme-long-random-token';
