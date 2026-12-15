import 'package:dio/dio.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

class ApiService {

  static const String baseUrl = 'http://10.0.2.2:8000/api';

  final Dio _dio = Dio(BaseOptions(
    baseUrl: baseUrl,
    connectTimeout: const Duration(seconds: 10),
    receiveTimeout: const Duration(seconds: 10),
    headers: {
      'Accept': 'application/json',
    },
  ));

  final FlutterSecureStorage _storage = const FlutterSecureStorage();

  ApiService() {
    // Interceptor: otomatis nempelin token Sanctum di setiap request
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final token = await _storage.read(key: 'auth_token');
          if (token != null) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          return handler.next(options);
        },
        onError: (DioException e, handler) {
          // Kalau token expired/invalid, bisa ditambah logic redirect ke login di sini nanti
          return handler.next(e);
        },
      ),
    );
  }

  // ===== AUTH =====

  Future<Response> login(String identitas, String password) async {
    return await _dio.post('/login', data: {
      'identitas': identitas,
      'password': password,
    });
  }

  Future<Response> register(Map<String, dynamic> data) async {
    return await _dio.post('/register', data: data);
  }

  /// Minta tautan reset kata sandi. Backend selalu membalas generik (200)
  /// berisi { message, cooldown_seconds }.
  Future<Response> forgotPassword(String identitas) async {
    return await _dio.post('/forgot-password', data: {
      'identitas': identitas,
    });
  }

  Future<void> saveToken(String token) async {
    await _storage.write(key: 'auth_token', value: token);
    // Ada login berhasil di ponsel ini: pemberitahuan pendaftaran tidak diperlukan lagi.
    await clearPendingIdentitas();
  }

  Future<void> logout() async {
    await _dio.post('/logout');
    await _storage.delete(key: 'auth_token');
  }

  // ===== PEMBERITAHUAN "AKUN DITERIMA" =====
  static const String _kPendingIdentitas = 'pending_identitas';
  static const String _kPendingWaktu = 'pending_waktu';
  static const Duration _kPendingBatas = Duration(days: 7);

  /// Dipanggil setelah daftar berhasil: ingat identitas warga di ponsel ini.
  Future<void> savePendingIdentitas(String identitas) async {
    await _storage.write(key: _kPendingIdentitas, value: identitas);
    await _storage.write(
      key: _kPendingWaktu,
      value: DateTime.now().millisecondsSinceEpoch.toString(),
    );
  }

  /// Identitas yang menunggu kabar diterima. Null jika tidak ada atau sudah lewat 7 hari.
  Future<String?> getPendingIdentitas() async {
    final identitas = await _storage.read(key: _kPendingIdentitas);
    final waktuStr = await _storage.read(key: _kPendingWaktu);
    if (identitas == null || identitas.isEmpty || waktuStr == null) return null;

    final waktu = int.tryParse(waktuStr);
    if (waktu == null) {
      await clearPendingIdentitas();
      return null;
    }

    final umur = DateTime.now()
        .difference(DateTime.fromMillisecondsSinceEpoch(waktu));
    if (umur > _kPendingBatas) {
      await clearPendingIdentitas();
      return null;
    }
    return identitas;
  }

  Future<void> clearPendingIdentitas() async {
    await _storage.delete(key: _kPendingIdentitas);
    await _storage.delete(key: _kPendingWaktu);
  }

  /// GET /api/status-akun -> true hanya jika akun sudah diterima pengurus.
  Future<bool> cekDiterima(String identitas) async {
    try {
      final res = await _dio.get('/status-akun', queryParameters: {
        'identitas': identitas,
      });
      final data = res.data;
      return data is Map && data['diterima'] == true;
    } catch (_) {
      return false;
    }
  }

  // ===== PROFIL =====
  /// GET /api/profil -> data profil milik user yang sedang login.
  Future<Response> getProfil() async {
    return await _dio.get('/profil');
  }

  // ===== SETORAN =====
  /// GET /api/jenis-sampah -> { data: [{ id, nama, harga_per_kg }] }
  Future<Response> getJenisSampah() async {
    return await _dio.get('/jenis-sampah');
  }

  /// POST /api/setoran (multipart). Kolom: jenis_id, berat_kg, foto (opsional).
  Future<Response> ajukanSetoran(FormData data) async {
    return await _dio.post('/setoran', data: data);
  }

  /// GET /api/riwayat-setoran -> { data: [{ id, jenis, berat_kg, nilai_rupiah, status, foto_path, tanggal }] }
  Future<Response> getRiwayatSetoran() async {
    return await _dio.get('/riwayat-setoran');
  }

  // ===== ANTREAN =====
  /// GET /api/jadwal-antrean -> { data: [{ id, tanggal, label, lokasi, mulai, selesai, kuota, terisi, sisa, bisa_daftar, alasan }] }
  Future<Response> getJadwalAntrean() async {
    return await _dio.get('/jadwal-antrean');
  }

  /// POST /api/antrean -> { message, data: { id, nomor_antrean } }
  Future<Response> daftarAntrean(int jadwalId) async {
    return await _dio.post('/antrean', data: {'jadwal_id': jadwalId});
  }

  /// GET /api/antrean-saya -> { data: [{ id, nomor_antrean, status, di_depan, sedang_dilayani, ... }] }
  Future<Response> getAntreanSaya() async {
    return await _dio.get('/antrean-saya');
  }

  /// POST /api/antrean/{id}/batal
  Future<Response> batalkanAntrean(int id) async {
    return await _dio.post('/antrean/$id/batal');
  }
 
  // ===== DASHBOARD =====
  Future<Response> getDashboard() async {
    return await _dio.get('/dashboard');
  }

 // ===== RIWAYAT TRANSAKSI =====
  Future<Response> getRiwayatTransaksi() async {
    return await _dio.get('/riwayat-transaksi');
  }

  // ===== SALDO =====
  Future<Response> getSaldoInsentif() async {
    return await _dio.get('/saldo-insentif');
  }

  Future<Response> ajukanPenarikan(int jumlah) async {
    return await _dio.post('/penarikan', data: {'jumlah': jumlah, 'metode': 'tunai'});
  }

  Future<Response> getNotifikasi() => _dio.get('/notifikasi');
}