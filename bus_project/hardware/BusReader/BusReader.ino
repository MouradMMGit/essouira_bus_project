// ESP32 DevKit + MFRC522 (SPI). Only for an isolated demo network.
#include <WiFi.h>
#include <HTTPClient.h>
#include <SPI.h>
#include <MFRC522.h>
#include <esp_random.h>

const char *ssid = "DEMO_WIFI";
const char *password = "DEMO_PASSWORD";
const char *url = "http://192.168.1.10:8000/payment/nfc";
const char *token = "SET_LOCAL_READER_TOKEN";
MFRC522 reader(5, 22);

String uuid() {
  uint8_t bytes[16];
  esp_fill_random(bytes, sizeof(bytes));
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  String id;
  for (int i=0; i<16; i++) {
    if (i==4 || i==6 || i==8 || i==10) id += '-';
    if (bytes[i] < 16) id += '0';
    id += String(bytes[i], HEX);
  }
  return id;
}

void setup() {
  Serial.begin(115200);
  SPI.begin(18, 19, 23, 5);
  reader.PCD_Init();
  WiFi.begin(ssid, password);
  WiFi.setAutoReconnect(true);
}

void loop() {
  delay(40);
  if (!reader.PICC_IsNewCardPresent() || !reader.PICC_ReadCardSerial()) return;
  String uid;
  for (byte i=0; i<reader.uid.size; i++) {
    if (reader.uid.uidByte[i] < 16) uid += '0';
    uid += String(reader.uid.uidByte[i], HEX);
  }
  reader.PICC_HaltA();
  reader.PCD_StopCrypto1();
  uid.toUpperCase();
  Serial.println("UID: " + uid);
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("WiFi indisponible");
    return;
  }
  String body = "{\"uid\":\"" + uid + "\",\"reference\":\"" + uuid() + "\"}";
  for (int attempt=0; attempt<2; attempt++) {
    WiFiClient client;
    HTTPClient http;
    http.begin(client, url);
    http.setTimeout(5000);
    http.addHeader("Content-Type", "application/json");
    http.addHeader("Accept", "application/json");
    http.addHeader("Authorization", String("Bearer ") + token);
    int status = http.POST(body);
    Serial.println(status);
    if (status > 0) Serial.println(http.getString());
    http.end();
    if (status > 0) return;
    delay(500);
  }
  Serial.println("Résultat inconnu : vérifier le journal avant de recommencer.");
}
