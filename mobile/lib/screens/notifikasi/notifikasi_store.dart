import 'package:shared_preferences/shared_preferences.dart';

/// Menyimpan id notifikasi yang sudah dibaca (di HP).
class NotifikasiStore {
  static const _kunci = 'notif_dibaca';

  static Future<Set<String>> ambil() async {
    final p = await SharedPreferences.getInstance();
    return (p.getStringList(_kunci) ?? []).toSet();
  }

  static Future<void> tambah(Iterable<String> ids) async {
    final p = await SharedPreferences.getInstance();
    final s = (p.getStringList(_kunci) ?? []).toSet()..addAll(ids);
    await p.setStringList(_kunci, s.toList());
  }
}