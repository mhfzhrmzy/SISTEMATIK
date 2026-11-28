import 'package:flutter/foundation.dart';

/// Konfigurasi alamat dasar API Laravel.
class KonfigurasiApi {
  KonfigurasiApi._();

  static const String _alamatDariDefine =
      String.fromEnvironment('API_BASE_URL');

  // Default saat Ngrok aktif. Ganti URL ini saat Ngrok-nya restart
  // (Ngrok free biasanya dapat domain acak baru setiap kali dijalankan).
  static const String _alamatNgrokDefault =
      'https://magnetism-hungrily-ricotta.ngrok-free.dev/api';

  /// Alamat dasar API yang dipakai seluruh layanan.
  ///
  /// Prioritas:
  /// 1. `--dart-define=API_BASE_URL=...` (jika diberikan saat `flutter run`)
  /// 2. Web / desktop -> `127.0.0.1`
  /// 3. Android (emulator & HP fisik) -> Ngrok
  ///
  /// Catatan:
  /// - Emulator Android sebenarnya bisa langsung ke localhost laptop via
  ///   `10.0.2.2`, tapi di sini default-nya Ngrok agar HP fisik dan
  ///   emulator sama-sama bisa langsung `flutter run` tanpa flag.
  /// - Saat Ngrok tidak aktif, ganti default ke `10.0.2.2` (emulator)
  ///   atau beri `--dart-define=API_BASE_URL=http://192.168.x.x:8000/api`
  ///   (HP fisik).
  static String get alamatDasar {
    final alamat =
        _alamatDariDefine.isNotEmpty ? _alamatDariDefine : _alamatDefault;

    return alamat.endsWith('/')
        ? alamat.substring(0, alamat.length - 1)
        : alamat;
  }

  static String get _alamatDefault {
    if (kIsWeb) {
      return 'http://127.0.0.1:8000/api';
    }

    // Android (emulator & HP fisik) default ke Ngrok agar bisa langsung
    // `flutter run` tanpa flag, selama Ngrok aktif di laptop.
    if (defaultTargetPlatform == TargetPlatform.android) {
      return _alamatNgrokDefault;
    }

    return 'http://127.0.0.1:8000/api';
  }

  /// Menormalkan URL foto profil agar selalu dapat diakses dari platform
  /// yang aktif (misalnya mengganti host localhost ke 10.0.2.2 di emulator Android
  /// atau menyematkan host jika URL berbentuk path relatif).
  static String? perbaikiUrlFoto(String? url) {
    if (url == null || url.trim().isEmpty) return null;
    final trimmed = url.trim();
    final uri = Uri.tryParse(trimmed);
    if (uri == null) return trimmed;

    // Jika path relatif (misal: /api/siswa/foto/... atau /storage/...), tempelkan alamat host
    if (!uri.hasScheme) {
      final base = alamatDasar.replaceAll(RegExp(r'/api/?$'), '');
      final cleanPath = trimmed.startsWith('/') ? trimmed : '/$trimmed';
      return '$base$cleanPath';
    }

    // Jika URL mengarah ke localhost/127.0.0.1 tapi base API sudah memakai
    // URL eksternal (Ngrok/IP LAN), ganti host-nya mengikuti base API.
    final baseApiUri = Uri.parse(alamatDasar);
    if ((uri.host == 'localhost' || uri.host == '127.0.0.1') &&
        (baseApiUri.host != 'localhost' && baseApiUri.host != '127.0.0.1')) {
      return uri.replace(
        host: baseApiUri.host,
        port: baseApiUri.hasPort ? baseApiUri.port : uri.port,
      ).toString();
    }

    return trimmed;
  }
}
