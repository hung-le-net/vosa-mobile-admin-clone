import '../config/app_env.dart';
import '../l10n/app_strings.dart';

class VosaValidators {
  VosaValidators._();

  static final RegExp _usernameRegex = RegExp(r'^[a-zA-Z0-9._-]{4,30}$');
  static final RegExp _emailRegex = RegExp(
    r'^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$',
  );
  static final RegExp _upperRegex = RegExp(r'[A-Z]');
  static final RegExp _lowerRegex = RegExp(r'[a-z]');
  static final RegExp _digitRegex = RegExp(r'[0-9]');
  static final RegExp _specialRegex = RegExp(r'[!@#\$%^&*(),.?":{}|<>_\-+=\\/\[\]~`]');

  static String? requiredField(String? value, String label, [AppStrings? strings]) {
    if (value == null || value.trim().isEmpty) {
      return strings != null && !strings.isVi
          ? 'Please enter $label'
          : 'Vui lòng nhập $label';
    }
    return null;
  }

  static String? maxLengthName(String? value, String label, {int max = 50, AppStrings? strings}) {
    final req = requiredField(value, label, strings);
    if (req != null) return req;
    if (value!.trim().length > max) {
      return strings != null && !strings.isVi
          ? '$label cannot exceed $max characters'
          : '$label không được vượt quá $max ký tự';
    }
    return null;
  }

  static String? username(String? value, [AppStrings? strings]) {
    final trimmed = value?.trim() ?? '';
    final isEn = strings != null && !strings.isVi;
    if (trimmed.isEmpty) {
      return isEn ? 'Please enter username' : 'Vui lòng nhập tên tài khoản';
    }
    if (trimmed.length < 4 || trimmed.length > 30) {
      return isEn
          ? 'Username must be between 4 and 30 characters'
          : 'Tên tài khoản phải từ 4 đến 30 ký tự';
    }
    if (!_usernameRegex.hasMatch(trimmed)) {
      return isEn
          ? 'Letters, numbers, ., _, - only (no spaces or accents)'
          : 'Tài khoản không dấu, không khoảng trắng (chỉ gồm chữ, số, ., _, -)';
    }
    return null;
  }

  static String? loginPassword(String? value, [AppStrings? strings]) {
    final isEn = strings != null && !strings.isVi;
    if (value == null || value.isEmpty) {
      return isEn ? 'Please enter password' : 'Vui lòng nhập mật khẩu';
    }
    if (value.length < 6) {
      return isEn
          ? 'Password must be at least 6 characters'
          : 'Mật khẩu tối thiểu 6 ký tự';
    }
    return null;
  }

  static String? strongPassword(String? value, [AppStrings? strings]) {
    final isEn = strings != null && !strings.isVi;
    if (value == null || value.isEmpty) {
      return isEn ? 'Please enter new password' : 'Vui lòng nhập mật khẩu mới';
    }
    if (value.length < 8) {
      return isEn
          ? 'New password must be at least 8 characters'
          : 'Mật khẩu mới tối thiểu 8 ký tự';
    }
    if (!_upperRegex.hasMatch(value)) {
      return isEn
          ? 'Password must contain at least 1 uppercase letter'
          : 'Mật khẩu phải chứa ít nhất 1 chữ hoa';
    }
    if (!_lowerRegex.hasMatch(value)) {
      return isEn
          ? 'Password must contain at least 1 lowercase letter'
          : 'Mật khẩu phải chứa ít nhất 1 chữ thường';
    }
    if (!_digitRegex.hasMatch(value)) {
      return isEn
          ? 'Password must contain at least 1 digit'
          : 'Mật khẩu phải chứa ít nhất 1 chữ số';
    }
    if (!_specialRegex.hasMatch(value)) {
      return isEn
          ? 'Password must contain at least 1 special character'
          : 'Mật khẩu phải chứa ít nhất 1 ký tự đặc biệt';
    }
    return null;
  }

  static PasswordStrengthChecklist evaluatePassword(String value) {
    return PasswordStrengthChecklist(
      minLength: value.length >= 8,
      hasUpper: _upperRegex.hasMatch(value),
      hasLower: _lowerRegex.hasMatch(value),
      hasDigit: _digitRegex.hasMatch(value),
      hasSpecial: _specialRegex.hasMatch(value),
    );
  }

  static String? confirmPassword(String? value, String original, [AppStrings? strings]) {
    final isEn = strings != null && !strings.isVi;
    if (value == null || value.isEmpty) {
      return isEn ? 'Please confirm password' : 'Vui lòng xác nhận mật khẩu';
    }
    if (value != original) {
      return isEn
          ? 'Confirmation password does not match'
          : 'Mật khẩu xác nhận không khớp';
    }
    return null;
  }

  static String? optionalEmail(String? value) {
    final trimmed = value?.trim() ?? '';
    if (trimmed.isEmpty) return null;
    if (!_emailRegex.hasMatch(trimmed)) {
      return 'Định dạng email không hợp lệ';
    }
    return null;
  }

  static String? validateReportRange(DateTime start, DateTime end) {
    if (end.isBefore(start)) {
      return 'Ngày kết thúc phải sau ngày bắt đầu';
    }
    final days = end.difference(start).inDays;
    if (days > AppEnv.maxReportDays) {
      return 'Khoảng thời gian tra cứu tối đa ${AppEnv.maxReportDays} ngày';
    }
    return null;
  }
}

class PasswordStrengthChecklist {
  const PasswordStrengthChecklist({
    required this.minLength,
    required this.hasUpper,
    required this.hasLower,
    required this.hasDigit,
    required this.hasSpecial,
  });

  final bool minLength;
  final bool hasUpper;
  final bool hasLower;
  final bool hasDigit;
  final bool hasSpecial;

  bool get isValid =>
      minLength && hasUpper && hasLower && hasDigit && hasSpecial;
}

