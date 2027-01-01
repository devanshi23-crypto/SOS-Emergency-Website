# SOS SMS and Call Setup

This project can send real SOS messages through Twilio using PHP. Twilio is an external service because a website cannot send SMS or make telephone calls by itself.

1. Create a Twilio account and obtain an Account SID, Auth Token, and a Twilio phone number that supports SMS and voice.
2. Copy `includes/sos_config.example.php` to `includes/sos_config.php`.
3. Replace the three placeholder values with your Twilio credentials and phone number in E.164 format, for example `+15005550006`.
4. Keep `enable_voice_calls` as `false` unless every contact has agreed to receive an automated SOS call. When true, the first confirmed emergency contact receives one voice call after SMS requests are made.
5. Add contacts in E.164 format, for example `+919876543210`, and confirm their permission in the app.

For a Twilio trial account, destination numbers must be verified in the Twilio console. Live SMS and calls may have provider charges.
