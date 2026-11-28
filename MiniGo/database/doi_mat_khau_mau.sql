-- Chạy nếu đã nhập SQL của bản MiniGo trước. Chỉ cập nhật tài khoản mẫu còn mật khẩu ban đầu.
USE minigo;
START TRANSACTION;

UPDATE users SET password_hash = '$2y$12$v25JfWIYan./.xcVN72L1.gA2IEwie8egUcaLBsyUPO.PEbh/JmnS'
WHERE email = 'nguyen@gmail.com' AND BINARY password_hash = '$2y$10$UuK1FUXq8Jqca9oUBq8U9OVAmnIWoDlxyds/Sn2xC/JocdaH9MDzi';

UPDATE users SET password_hash = '$2y$12$S8rijMl4rIXXjS1BLV79N.cC2QiocVNZMmXFMFfS1YFIwt3YSC4Om'
WHERE email = 'tran@gmail.com' AND BINARY password_hash = '$2y$10$kk45OrXiS1PHSRo4UWH22eaBq7rGJWB0klKJ2iQj0YinZ9OGpC4Ti';

UPDATE users SET password_hash = '$2y$12$kh7BM06EIpnKuEsMBsh9Ou8ojYGLjBfh2.HSZYF/eJ/qjLfZbrdSS'
WHERE email = 'le@gmail.com' AND BINARY password_hash = '$2y$10$LFoKlz2tBiL2i.ZsfRhLQO0oMYme6km9/ITN3WhLI/RF5sp8jQegy';

UPDATE users SET password_hash = '$2y$12$aDQ9Xdrg4xyQuTlyCSnTFO7O5U1egCeJdXGWox4FGLNMQYh4ulT9q'
WHERE email = 'pham@gmail.com' AND BINARY password_hash = '$2y$10$aaVbpx9NObnkM6uTB00z0eACJkaW36EvYc3DaNRjTxry3MpaNLIpC';

UPDATE users SET password_hash = '$2y$12$BpLS1xnLWDEMPSGnZWiLE.TWBvM1ZeWbt5uvPSj//Ow4P9HIF2Fki'
WHERE email = 'vo@gmail.com' AND BINARY password_hash = '$2y$10$pJS8gTdk.dar4vcIIn2SdeXBbIhk3Rqggo7OyD74RqPkMd9RPLgbK';

COMMIT;
