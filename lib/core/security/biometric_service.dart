import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:local_auth/local_auth.dart';

abstract class BiometricService {
  Future<bool> isSupported();
  Future<bool> authenticate({required String reason});
}

class LocalBiometricService implements BiometricService {
  LocalBiometricService([LocalAuthentication? auth])
      : _auth = auth ?? LocalAuthentication();

  final LocalAuthentication _auth;

  @override
  Future<bool> isSupported() async {
    try {
      final supported = await _auth.isDeviceSupported();
      final canCheck = await _auth.canCheckBiometrics;
      return supported || canCheck;
    } catch (_) {
      return false;
    }
  }

  @override
  Future<bool> authenticate({required String reason}) async {
    try {
      return await _auth.authenticate(
        localizedReason: reason,
        biometricOnly: false,
        persistAcrossBackgrounding: true,
      );
    } catch (_) {
      return false;
    }
  }
}

class FakeBiometricService implements BiometricService {
  FakeBiometricService({this.supported = true, this.shouldPass = true});

  bool supported;
  bool shouldPass;

  @override
  Future<bool> isSupported() async => supported;

  @override
  Future<bool> authenticate({required String reason}) async => shouldPass;
}

final biometricServiceProvider = Provider<BiometricService>(
  (ref) => LocalBiometricService(),
);

