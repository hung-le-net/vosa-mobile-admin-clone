import 'package:bcrypt/bcrypt.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:vosa_admin/core/network/dio_client.dart';

void main() {
  test('bcrypt handshake hash verifies against shared hook + identifier', () {
    const hook = 'web:vosa_secret_hook';
    const identifier = 'vosa-mobile-test-001';
    final hash = BCrypt.hashpw('$hook$identifier', BCrypt.gensalt(logRounds: 10));

    expect(BCrypt.checkpw('$hook$identifier', hash), isTrue);
    expect(BCrypt.checkpw('${hook}other', hash), isFalse);
  });

  test('md5Hex produces standard lowercase 32-char digest for Laravel login', () {
    expect(md5Hex('Admin@123'), '0e7517141fb53f21ee439b355b5a1d0a');
  });
}

