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
  }

  Future<void> logout() async {
    await _dio.post('/logout');
    await _storage.delete(key: 'auth_token');
  }

  // ===== PROFIL =====
  /// GET /api/profil -> data profil milik user yang sedang login.
  Future<Response> getProfil() async {
    return await _dio.get('/profil');
  }

  // ===== SETORAN =====
  Future<Response> getJenisSampah() async {
    return await _dio.get('/jenis-sampah');
  }

  Future<Response> ajukanSetoran(FormData data) async {
    return await _dio.post('/setoran', data: data);
  }

  Future<Response> getRiwayatSetoran() async {
    return await _dio.get('/riwayat-setoran');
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