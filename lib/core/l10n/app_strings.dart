import '../settings/app_settings_provider.dart';

class AppStrings {
  const AppStrings._(this.language);

  final AppLanguage language;

  static AppStrings of(AppLanguage language) => AppStrings._(language);

  bool get isVi => language == AppLanguage.vi;

  // Common
  String get retry => isVi ? 'Thử lại' : 'Retry';
  String get cancelButton => isVi ? 'Hủy' : 'Cancel';
  String get resetButton => isVi ? 'Đặt lại' : 'Reset';
  String get applyButton => isVi ? 'Áp dụng' : 'Apply';
  String get allOption => isVi ? 'Tất cả' : 'All';
  String get readOnlyBadge => isVi ? 'Chỉ xem' : 'Read-Only';
  String get activeStatus => isVi ? 'Đang hoạt động' : 'Active';
  String get lockedStatus => isVi ? 'Đã khóa' : 'Locked';
  String get offlineMessage => isVi
      ? 'Mất kết nối mạng. Vui lòng kiểm tra Wi-Fi/4G.'
      : 'No internet connection. Please check Wi-Fi/4G.';
  String get importDirection => isVi ? 'Nhập' : 'Import';
  String get exportDirection => isVi ? 'Xuất' : 'Export';
  String get importWarehouse => isVi ? 'Nhập kho' : 'Import';
  String get exportWarehouse => isVi ? 'Xuất kho' : 'Export';
  String get tonsUnit => isVi ? 'tấn' : 'tons';
  String get minutesUnit => isVi ? 'phút' : 'mins';
  String get hoursUnit => isVi ? 'giờ' : 'hrs';

  String roleLabel(String code, [String? fallback]) {
    return switch (code.toLowerCase()) {
      'admin' || 'system_admin' =>
        isVi ? 'Admin Hệ thống' : 'System Admin',
      'warehouse_manager' => isVi ? 'Quản lý kho' : 'Warehouse Manager',
      'warehouse_staff' => isVi ? 'Nhân viên kho' : 'Warehouse Staff',
      'weighing_staff' => isVi ? 'Nhân viên trạm cân' : 'Weighing Staff',
      'operator' => isVi ? 'Điều hành cảng' : 'Port Operator',
      'ceo' => isVi ? 'Ban Giám đốc' : 'Executive (CEO)',
      'client' => isVi ? 'Khách hàng' : 'Client',
      _ => fallback ?? code,
    };
  }

  // Navigation bar tabs
  String get navDashboard => isVi ? 'Tổng quan' : 'Overview';
  String get navInventory => isVi ? 'Tồn kho' : 'Inventory';
  String get navWeighing => isVi ? 'Phiếu cân' : 'Weighing';
  String get navUsers => isVi ? 'Quản lý' : 'Management';
  String get navAccount => isVi ? 'Tài khoản' : 'Account';

  // Dashboard Screen
  String get dashboardTitle =>
      isVi ? 'Tổng quan khai thác' : 'Operations Overview';
  String get periodToday => isVi ? 'Hôm nay' : 'Today';
  String get periodLast7Days => isVi ? '7 ngày qua' : 'Last 7 Days';
  String get periodThisMonth => isVi ? 'Tháng này' : 'This Month';
  String get dashboardLoadError => isVi
      ? 'Không thể tải dữ liệu tổng quan.'
      : 'Unable to load dashboard data.';
  String get kpiImportVolume =>
      isVi ? 'Sản lượng Nhập kho' : 'Import Volume';
  String get kpiExportVolume =>
      isVi ? 'Sản lượng Xuất kho' : 'Export Volume';
  String get kpiActivePlans =>
      isVi ? 'Kế hoạch đang Mở' : 'Active Open Plans';
  String kpiOrdersCount(int count) =>
      isVi ? '$count lệnh' : '$count orders';
  String kpiImportExportBreakdown(int imp, int exp) =>
      isVi ? 'Nhập: $imp • Xuất: $exp' : 'Import: $imp • Export: $exp';
  String get kpiVesselsAndTrucks =>
      isVi ? 'Tàu & Lượt xe' : 'Vessels & Trucks';
  String kpiVesselsCount(int count) =>
      isVi ? '$count tàu' : '$count vessels';
  String kpiCompletedTrucks(String formattedCount) => isVi
      ? '$formattedCount lượt xe hoàn thành'
      : '$formattedCount trucks completed';
  String dashboardChartTitle(String periodApiValue) => switch (periodApiValue) {
        '7d' => isVi ? 'Sản lượng 7 ngày qua' : '7-Day Volume Trend',
        'month' => isVi ? 'Sản lượng trong tháng' : 'Month-to-Date Volume',
        _ => isVi ? 'Biểu đồ sản lượng' : 'Volume Trend',
      };
  String get chartImportLegend => isVi ? 'Nhập' : 'Import';
  String get chartExportLegend => isVi ? 'Xuất' : 'Export';
  String chartUnitHint(String unit) => isVi ? 'Đơn vị: $unit' : 'Unit: $unit';
  String get dashboardChartEmpty =>
      isVi ? 'Chưa có dữ liệu cân trong kỳ' : 'No weighing data in period';
  String get operationalAlertsTitle =>
      isVi ? 'Cảnh báo vận hành' : 'Operational Alerts';
  String get noAlertsMessage => isVi
      ? 'Không phát hiện cảnh báo vượt tải hoặc tồn kho âm.'
      : 'No overload or negative inventory alerts detected.';
  String get severityHigh => isVi ? 'Cao' : 'High';
  String get severityMedium => isVi ? 'Trung bình' : 'Medium';
  String get alertTypeOverload => isVi ? 'Vượt tải' : 'Overload';
  String get alertTypeNegativeStock => isVi ? 'Tồn kho âm' : 'Negative Stock';
  String activePlansProgressTitle(int count) => isVi
      ? 'Tiến độ kế hoạch đang Mở ($count)'
      : 'Active Open Plans Progress ($count)';
  String get noActivePlansMessage => isVi
      ? 'Hiện không có kế hoạch nào đang ở trạng thái Mở.'
      : 'No transport plans are currently in Open status.';
  String cargoOwnerPrefix(String name) =>
      isVi ? 'Chủ hàng: $name' : 'Owner: $name';

  // Inventory Report Screen
  String get inventoryTitle =>
      isVi ? 'Báo cáo tồn kho' : 'Inventory Report';
  String get inventoryFilterTooltip =>
      isVi ? 'Bộ lọc tồn kho' : 'Inventory filters';
  String get onlyInStockChip =>
      isVi ? 'Chỉ hàng còn tồn' : 'In-stock only';
  String get inventoryLoadError => isVi
      ? 'Không thể tải báo cáo tồn kho.'
      : 'Unable to load inventory report.';
  String get inventoryChartTitle => isVi
      ? 'Phân bổ tồn kho (Top 5 & Khác)'
      : 'Inventory Breakdown (Top 5 & Other)';
  String get chartByWarehouse => isVi ? 'Theo Kho' : 'By Warehouse';
  String get chartByProduct => isVi ? 'Theo Hàng hóa' : 'By Commodity';
  String get noChartData =>
      isVi ? 'Chưa có dữ liệu biểu đồ' : 'No chart data available';
  String get grandTotalWarehouseTitle => isVi
      ? 'Tổng cộng toàn hệ thống kho'
      : 'System-wide Warehouse Grand Total';
  String get openingShort => isVi ? 'Đầu kỳ' : 'Opening';
  String get importShort => isVi ? 'Nhập kỳ' : 'Import';
  String get exportShort => isVi ? 'Xuất kỳ' : 'Export';
  String get closingShort => isVi ? 'Cuối kỳ' : 'Closing';
  String inventoryDetailSectionTitle(int count) => isVi
      ? 'Chi tiết Xuất – Nhập – Tồn ($count dòng)'
      : 'In – Out – Balance Details ($count rows)';
  String get emptyInventoryTitle => isVi
      ? 'Không có dữ liệu tồn kho phù hợp'
      : 'No matching inventory records';
  String get emptyInventorySubtitle => isVi
      ? 'Thử mở rộng khoảng thời gian hoặc bỏ bộ lọc.'
      : 'Try expanding the date range or clearing filters.';
  String get negativeStockBadge => isVi ? 'TỒN ÂM' : 'NEGATIVE';
  String closingBalancePrefix(String val) =>
      isVi ? 'Cuối kỳ: $val' : 'Closing: $val';
  String get cargoOwnerLabel => isVi ? 'Chủ hàng' : 'Cargo Owner';
  String get openingBalanceLabel => isVi ? 'Tồn đầu kỳ' : 'Opening Balance';
  String get periodImportLabel => isVi ? 'Nhập trong kỳ' : 'Period Import';
  String get periodExportLabel => isVi ? 'Xuất trong kỳ' : 'Period Export';
  String get adjustmentLabel => isVi ? 'Hiệu chỉnh' : 'Adjustment';
  String get stockTransferLabel => isVi ? 'Chuyển kho' : 'Stock Transfer';
  String get closingBalanceLabel => isVi ? 'Tồn cuối kỳ' : 'Closing Balance';
  String get inventoryFilterSheetTitle => isVi
      ? 'Bộ lọc Báo cáo Tồn kho (BC-VOSA-07D)'
      : 'Inventory Report Filters (BC-VOSA-07D)';
  String dateRangeButtonLabel(int maxDays, String start, String end) => isVi
      ? 'Khoảng ngày (tối đa $maxDays ngày): $start - $end'
      : 'Date range (max $maxDays days): $start - $end';
  String get warehouseLabel => isVi ? 'Kho' : 'Warehouse';
  String get vesselLabel => isVi ? 'Tàu' : 'Vessel';
  String get voyageNoLabel => isVi ? 'Số hiệu chuyến tàu' : 'Voyage No.';
  String get commodityLabel => isVi ? 'Hàng hóa' : 'Commodity';
  String get onlyInStockCheckboxLabel => isVi
      ? 'Chỉ tìm hàng tồn kho (ẩn tồn = 0)'
      : 'Only show items in stock (hide balance = 0)';

  // Weighing Slips Screen
  String get weighingSlipsTitle =>
      isVi ? 'Thống kê phiếu cân' : 'Weighing Slips Statistics';
  String get weighingFilterTooltip =>
      isVi ? 'Bộ lọc phiếu cân' : 'Weighing slip filters';
  String get searchSlipHint => isVi
      ? 'Tra cứu theo số phiếu cân...'
      : 'Search by slip number...';
  String get slipCountLabel => isVi ? 'Số lượt phiếu' : 'Total Slips';
  String get totalCargoWeightLabel => isVi ? 'Tổng TL hàng' : 'Net Cargo Wt';
  String get totalDifferenceLabel => isVi ? 'Tổng chênh lệch' : 'Total Diff';
  String get emptySlipsTitle => isVi
      ? 'Không có phiếu cân nào phù hợp'
      : 'No matching weighing slips';
  String get emptySlipsSubtitle => isVi
      ? 'Thử điều chỉnh bộ lọc hoặc khoảng thời gian.'
      : 'Try adjusting filters or date range.';
  String get weighingFilterSheetTitle => isVi
      ? 'Bộ lọc Phiếu cân (BC-VOSA-08)'
      : 'Weighing Slip Filters (BC-VOSA-08)';
  String get cargoDirectionLabel => isVi ? 'Hướng hàng' : 'Direction';
  String get inputModeLabel => isVi ? 'Hình thức nhập' : 'Input Mode';
  String get weighedModeLabel => isVi ? 'Qua cân' : 'Weighbridge';
  String get manualModeLabel => isVi ? 'Không qua cân' : 'Manual Entry';
  String get planLabel => isVi ? 'Kế hoạch' : 'Transport Plan';
  String truckPrefix(String plate) => isVi ? 'Xe: $plate' : 'Truck: $plate';
  String slipDetailTitle(String number) => isVi
      ? 'Chi tiết phiếu cân $number'
      : 'Weighing Slip Detail $number';
  String get journeyInfoSection =>
      isVi ? 'Thông tin hành trình' : 'Journey Information';
  String get slipNumberLabel => isVi ? 'Số phiếu' : 'Slip No.';
  String get roNumberLabel => isVi ? 'Số RO' : 'RO No.';
  String get declarationNumberLabel =>
      isVi ? 'Số tờ khai' : 'Declaration No.';
  String get orderCodeLabel => isVi ? 'Mã lệnh' : 'Order Code';
  String get vesselVoyageLabel => isVi ? 'Chuyến tàu' : 'Vessel / Voyage';
  String get bargeLabel => isVi ? 'Sà lan' : 'Barge';
  String get weighbridgeLabel => isVi ? 'Cầu cân' : 'Weighbridge';
  String get truckTrailerLabel => isVi ? 'Số xe / Mooc' : 'Truck / Trailer';
  String get sealNumberLabel => isVi ? 'Số chì' : 'Seal No.';
  String get timeInLabel => isVi ? 'Ngày giờ vào' : 'Time In';
  String get timeOutLabel => isVi ? 'Ngày giờ ra' : 'Time Out';
  String get handlingTimeLabel =>
      isVi ? 'Thời gian làm hàng' : 'Handling Time';
  String get weightInfoSection => isVi
      ? 'Thông tin trọng lượng (Chuẩn VOSA)'
      : 'Weight Breakdown (VOSA Standard)';
  String get grossLoadedLabel => isVi ? 'Cân bì + Hàng' : 'Gross (Truck + Cargo)';
  String get truckTareLabel => isVi ? 'Cân bì xe' : 'Truck Tare';
  String get totalWeightLabel => isVi ? 'Tổng trọng lượng' : 'Total Weight';
  String packagingTareLabel(String count, String unitWt) => isVi
      ? 'Trọng lượng bì bao bì ($count × $unitWt)'
      : 'Packaging Tare ($count × $unitWt)';
  String get actualNetWeightLabel =>
      isVi ? 'Trọng lượng hàng thực tế' : 'Actual Net Cargo Weight';
  String get deliveredWeightLabel =>
      isVi ? 'Khối lượng đã giao' : 'Delivered Weight';
  String get deliveryDifferenceLabel =>
      isVi ? 'Chênh lệch giao nhận' : 'Delivery Difference';

  // Users & RBAC Screen
  String get usersTitle =>
      isVi ? 'Người dùng & Phân quyền' : 'Users & Permissions';
  String get permissionMatrixBtn =>
      isVi ? 'Ma trận quyền' : 'Permissions Matrix';
  String get createUserBtn => isVi ? 'Tạo tài khoản' : 'Create User';
  String get searchUsersHint => isVi
      ? 'Tìm theo tên, tài khoản, email, SĐT...'
      : 'Search by name, username, email, phone...';
  String get allRolesChip => isVi ? 'Tất cả vai trò' : 'All Roles';
  String get emptyUsersTitle => isVi
      ? 'Không tìm thấy tài khoản nào'
      : 'No user accounts found';
  String get emptyUsersSubtitle => isVi
      ? 'Thử điều chỉnh từ khóa hoặc bộ lọc vai trò.'
      : 'Try adjusting your search keyword or role filter.';
  String get userDetailTitle =>
      isVi ? 'Chi tiết tài khoản' : 'User Account Details';
  String get senderEmailLabel => isVi ? 'Email gửi' : 'Sender Email';
  String get createdAtLabel => isVi ? 'Ngày tạo' : 'Created At';
  String get updatedAtLabel => isVi ? 'Cập nhật gần nhất' : 'Last Updated';
  String get editUserAndRoleBtn => isVi
      ? 'Chỉnh sửa thông tin & Phân quyền'
      : 'Edit Info & Role Assignment';
  String get resetPasswordBtn =>
      isVi ? 'Đặt lại mật khẩu' : 'Reset Password';
  String get lockAccountBtn => isVi ? 'Khóa tài khoản' : 'Lock Account';
  String get unlockAccountBtn =>
      isVi ? 'Mở khóa tài khoản' : 'Unlock Account';
  String get deleteAccountBtn => isVi ? 'Xóa tài khoản' : 'Delete Account';
  String get cannotModifySelfNote => isVi
      ? 'Không thể tự khóa hoặc tự xóa tài khoản đang đăng nhập.'
      : 'Cannot lock or delete your currently logged-in account.';
  String get editAccountTitle =>
      isVi ? 'Chỉnh sửa tài khoản' : 'Edit User Account';
  String get createAccountTitle =>
      isVi ? 'Tạo tài khoản mới' : 'Create User Account';
  String get firstNameLabel => isVi ? 'Họ *' : 'First Name *';
  String get lastNameLabel => isVi ? 'Tên *' : 'Last Name *';
  String get usernameInputLabel => isVi
      ? 'Tài khoản (dùng để đăng nhập) *'
      : 'Username (for login) *';
  String get passwordInputLabel => isVi ? 'Mật khẩu *' : 'Password *';
  String get roleInputLabel => isVi ? 'Vai trò *' : 'Role *';
  String get viewPermissionMatrixBtn =>
      isVi ? 'Xem ma trận phân quyền' : 'View permission matrix';
  String get saveChangesBtn => isVi ? 'Lưu thay đổi' : 'Save Changes';
  String get rbacMatrixTitle =>
      isVi ? 'Ma trận phân quyền (RBAC)' : 'Role Permissions Matrix (RBAC)';
  String permissionsCountLabel(int count) =>
      isVi ? '$count quyền' : '$count permissions';

  // Account & Settings screen
  String get accountTitle =>
      isVi ? 'Tài khoản & Cài đặt' : 'Account & Settings';
  String get personalInfo =>
      isVi ? 'Thông tin cá nhân' : 'Personal Information';
  String get emailLabel => 'Email';
  String get phoneLabel => isVi ? 'Số điện thoại' : 'Phone Number';
  String get addressLabel => isVi ? 'Địa chỉ' : 'Address';
  String get lastLoginLabel =>
      isVi ? 'Đăng nhập gần nhất' : 'Last Login';
  String get notUpdated => isVi ? 'Chưa cập nhật' : 'Not updated';

  String get appearanceAndLanguageSection =>
      isVi ? 'Giao diện & Ngôn ngữ' : 'Appearance & Language';
  String get darkModeTitle => isVi ? 'Chế độ tối (Dark Mode)' : 'Dark Mode';
  String get darkModeSubtitle => isVi
      ? 'Giao diện nền tối giúp giảm mỏi mắt khi giám sát ban đêm'
      : 'Dark theme for comfortable night-shift monitoring';
  String get languageTitle => isVi ? 'Ngôn ngữ hiển thị' : 'Display Language';
  String get languageSubtitle => isVi
      ? 'Chuyển đổi giữa Tiếng Việt và Tiếng Anh'
      : 'Switch between Vietnamese and English';

  String get biometricTitle =>
      isVi ? 'Mở khóa bằng sinh trắc học' : 'Biometric Unlock';
  String get biometricAvailableSubtitle => isVi
      ? 'Dùng Face ID / Vân tay để mở khóa nhanh'
      : 'Use Face ID / Fingerprint for quick unlock';
  String get biometricUnavailableSubtitle => isVi
      ? 'Thiết bị chưa bật hoặc không hỗ trợ sinh trắc học'
      : 'Biometrics not enabled or unsupported on this device';

  String get changePasswordTitle => isVi ? 'Đổi mật khẩu' : 'Change Password';
  String get changePasswordSubtitle => isVi
      ? 'Yêu cầu tối thiểu 8 ký tự, chữ hoa, thường, số, ký tự đặc biệt'
      : 'Minimum 8 characters with uppercase, lowercase, digit & special char';

  String get notificationSettingsTitle =>
      isVi ? 'Cài đặt thông báo đẩy' : 'Push Notification Settings';
  String get notificationSettingsSubtitle => isVi
      ? 'Cảnh báo vượt tải, kế hoạch, tồn kho âm'
      : 'Overload, plan status, and negative inventory alerts';

  String get logoutButton => isVi ? 'Đăng xuất' : 'Log Out';
  String get logoutConfirmTitle =>
      isVi ? 'Xác nhận đăng xuất' : 'Confirm Log Out';
  String get logoutConfirmMessage => isVi
      ? 'Phiên làm việc hiện tại sẽ kết thúc và xóa thông tin xác thực trên thiết bị.'
      : 'Your current session will end and local credentials will be cleared.';

  // Login Screen
  String get loginHeaderSubtitle => isVi
      ? 'Quản trị định danh & Giám sát khai thác kho cảng'
      : 'Identity Management & Port Operational Monitoring';
  String get loginCardTitle =>
      isVi ? 'Đăng nhập Quản trị viên' : 'Admin Login';
  String get loginCardSubtitle => isVi
      ? 'Chỉ tài khoản vai trò Admin Hệ thống được phép truy cập.'
      : 'Only System Admin role accounts are permitted to access.';
  String get usernameLabel => isVi ? 'Tên tài khoản' : 'Username';
  String get passwordLabel => isVi ? 'Mật khẩu' : 'Password';
  String get loginButton => isVi ? 'Đăng nhập' : 'Log In';
  String get unlockWithBiometricBtn =>
      isVi ? 'Mở khóa bằng sinh trắc học' : 'Unlock with Biometrics';
  String get demoMockHint => isVi
      ? 'Tài khoản demo (Mock): admin / Admin@123\n(Thử staff / Staff@123 để kiểm tra chặn quyền)'
      : 'Demo account (Mock): admin / Admin@123\n(Try staff / Staff@123 to test access restriction)';
  String get serverConfigBtn =>
      isVi ? 'Cấu hình máy chủ' : 'Server Config';
  String get serverConfigTitle =>
      isVi ? 'Cấu hình địa chỉ máy chủ (API)' : 'Configure Server URL (API)';
  String get serverUrlLabel => isVi ? 'Địa chỉ Base URL' : 'Base URL';
  String get serverUrlHint => 'http://192.168.100.107:8000/api';
  String get serverUrlInvalidMsg => isVi
      ? 'URL phải bắt đầu bằng http:// hoặc https://'
      : 'URL must start with http:// or https://';
  String get resetDefaultUrlBtn =>
      isVi ? 'Mặc định' : 'Reset Default';
  String get saveServerConfigBtn =>
      isVi ? 'Lưu cấu hình' : 'Save Config';
  String serverConfigSavedMsg(String url) => isVi
      ? 'Đã đổi máy chủ API: $url'
      : 'Updated API server: $url';

  // Biometric & Lock Screen
  String get sessionLockedTitle =>
      isVi ? 'Phiên làm việc đang khóa' : 'Session Locked';
  String sessionLockedUserPrompt(String username) => isVi
      ? 'Tài khoản: $username\nXác thực lại để tiếp tục.'
      : 'Account: $username\nAuthenticate to continue.';
  String get enterPasswordToUnlock =>
      isVi ? 'Nhập mật khẩu để mở khóa' : 'Enter password to unlock';
  String get confirmPasswordBtn =>
      isVi ? 'Xác nhận mật khẩu' : 'Confirm Password';
  String get logoutAccountBtn =>
      isVi ? 'Đăng xuất tài khoản' : 'Log out of account';
  String get privacyProtectedText =>
      isVi ? 'Nội dung đã được bảo vệ' : 'Content protected';

  // Change Password Screen
  String get currentPasswordLabel =>
      isVi ? 'Mật khẩu hiện tại' : 'Current Password';
  String get newPasswordLabel =>
      isVi ? 'Mật khẩu mới' : 'New Password';
  String get confirmNewPasswordLabel =>
      isVi ? 'Xác nhận mật khẩu mới' : 'Confirm New Password';
  String get updatePasswordButton =>
      isVi ? 'Cập nhật mật khẩu' : 'Update Password';
  String get changePasswordSuccess => isVi
      ? 'Đổi mật khẩu thành công. Các phiên đăng nhập khác đã bị thu hồi.'
      : 'Password changed successfully. Other active sessions have been revoked.';
  String get changePasswordGenericError => isVi
      ? 'Không thể đổi mật khẩu. Vui lòng thử lại.'
      : 'Unable to change password. Please try again.';
  String get pwMinLength =>
      isVi ? 'Tối thiểu 8 ký tự' : 'At least 8 characters';
  String get pwUpperLower => isVi
      ? 'Có chữ hoa (A-Z) và chữ thường (a-z)'
      : 'Upper (A-Z) and lower case (a-z)';
  String get pwDigit =>
      isVi ? 'Có chữ số (0-9)' : 'At least one digit (0-9)';
  String get pwSpecial =>
      isVi ? 'Có ký tự đặc biệt (!@#%...)' : 'Special character (!@#%...)';

  // Notification Settings Screen
  String get notifOverloadTitle => isVi
      ? 'Cảnh báo phiếu cân xuất vượt tải'
      : 'Overload Weighing Slip Alert';
  String get notifOverloadSubtitle => isVi
      ? 'Nhận thông báo khi vượt trọng lượng vận tải hoặc ngưỡng quá hạn'
      : 'Receive alerts when payload exceeds limits or tolerance thresholds';
  String get notifPlanStatusTitle => isVi
      ? 'Cảnh báo thay đổi trạng thái kế hoạch'
      : 'Plan Status Change Alert';
  String get notifPlanStatusSubtitle => isVi
      ? 'Nhận thông báo khi kế hoạch chuyển sang Mở hoặc Kết thúc'
      : 'Receive alerts when plans change to Open or Completed';
  String get notifNegativeStockTitle => isVi
      ? 'Cảnh báo tồn kho âm bất thường'
      : 'Abnormal Negative Stock Alert';
  String get notifNegativeStockSubtitle => isVi
      ? 'Cảnh báo ngay khi tồn cuối kỳ mặt hàng tại kho < 0'
      : 'Immediate alert when closing inventory balance falls below zero';
  String get notifFooterNote => isVi
      ? 'Cấu hình được đồng bộ với dịch vụ thông báo đẩy (OneSignal) của hệ thống VOSA.'
      : 'Configuration is synchronized with VOSA push notification service (OneSignal).';
  String get notifSaveError => isVi
      ? 'Không thể lưu cài đặt thông báo. Vui lòng thử lại.'
      : 'Unable to save notification settings. Please try again.';

  // Role Descriptions & Permissions
  String roleDescription(String code, [String? fallback]) {
    return switch (code.toLowerCase()) {
      'admin' || 'system_admin' => isVi
          ? 'Toàn quyền quản trị định danh, phân quyền và giám sát vận hành.'
          : 'Full administration of identity, permissions, and operational monitoring.',
      'warehouse_manager' => isVi
          ? 'Điều phối kế hoạch nhập/xuất kho, duyệt tách phiếu và xem báo cáo.'
          : 'Coordinates warehouse import/export plans, approves slip splits, and views reports.',
      'warehouse_staff' => isVi
          ? 'Thực hiện kiểm đếm, nhập xuất hàng tại kho và xem phiếu cân.'
          : 'Performs stocktaking, warehouse intake/dispatch, and inspects weighing slips.',
      'weighing_staff' => isVi
          ? 'Ghi nhận trọng lượng xe qua cân và lập phiếu cân.'
          : 'Records vehicle weights at weighbridge and generates weighing slips.',
      'operator' => isVi
          ? 'Theo dõi kế hoạch tàu/sà lan và báo cáo giao nhận.'
          : 'Monitors vessel/barge plans and delivery reports.',
      'ceo' => isVi
          ? 'Giám sát tổng quan sản lượng, tồn kho và cảnh báo vận hành.'
          : 'Monitors overall throughput, inventory levels, and operational alerts.',
      _ => fallback ?? '',
    };
  }

  String permissionGroup(String group) {
    return switch (group) {
      'Hệ thống & Người dùng' =>
        isVi ? 'Hệ thống & Người dùng' : 'System & Users',
      'Khai thác kho cảng' =>
        isVi ? 'Khai thác kho cảng' : 'Port Operations',
      'Trạm cân & Phiếu cân' =>
        isVi ? 'Trạm cân & Phiếu cân' : 'Weighbridge & Slips',
      'Báo cáo & Tồn kho' =>
        isVi ? 'Báo cáo & Tồn kho' : 'Reports & Inventory',
      _ => group,
    };
  }

  String permissionLabel(String code, [String? fallback]) {
    return switch (code) {
      'user:read' || 'users.view' =>
        isVi ? 'Xem danh sách người dùng' : 'View users list',
      'user:create' || 'users.create' =>
        isVi ? 'Tạo mới tài khoản' : 'Create user account',
      'user:update' || 'users.update' =>
        isVi ? 'Cập nhật tài khoản & phân quyền' : 'Update account & roles',
      'user:delete' || 'users.delete' =>
        isVi ? 'Khóa / Xóa tài khoản' : 'Lock / Delete account',
      'plan:read' => isVi ? 'Xem kế hoạch giao nhận' : 'View delivery plans',
      'plan:write' => isVi ? 'Tạo / Sửa / Chốt kế hoạch' : 'Create / Edit / Close plan',
      'weighing_slip:read' || 'reports.weighing_slips.view' =>
        isVi ? 'Tra cứu phiếu cân' : 'Lookup weighing slips',
      'weighing_slip:write' =>
        isVi ? 'Cân xe / Tách phiếu cân' : 'Weigh vehicle / Split slip',
      'report:read' || 'reports.inventory.view' || 'dashboard.view' =>
        isVi ? 'Xem báo cáo tồn kho & sản lượng' : 'View inventory & throughput reports',
      'roles.view' =>
        isVi ? 'Xem ma trận phân quyền' : 'View permissions matrix',
      _ => fallback ?? code,
    };
  }

  // Dashboard Operational Alerts
  String alertTitle(String id, String fallback) {
    return switch (id) {
      'al_overload_101' => isVi
          ? 'Xuất vượt trọng lượng cho phép (LGN-2026-1108)'
          : 'Export cargo exceeded permissible weight (LGN-2026-1108)',
      'al_neg_stock_1' => isVi
          ? 'Phát hiện tồn kho âm: Khô đậu tương Argentina'
          : 'Abnormal negative stock detected: Argentina Soybean Meal',
      'al_warn_104' => isVi
          ? 'Gần chạm ngưỡng cảnh báo xuất (LGN-2026-1118)'
          : 'Approaching dispatch warning limit (LGN-2026-1118)',
      _ => fallback,
    };
  }

  String alertDescription(String id, String fallback) {
    return switch (id) {
      'al_overload_101' => isVi
          ? 'Đã cân 2.145 tấn / Kế hoạch 2.000 tấn (vượt ngưỡng cho phép 2.100 tấn).'
          : 'Weighed 2,145 tons / Planned 2,000 tons (exceeded threshold 2,100 tons).',
      'al_neg_stock_1' => isVi
          ? 'Tồn cuối kỳ tại Kho Cái Lân 3 đang là -12.450 kg. Cần đối soát phiếu cân.'
          : 'Ending balance at Cai Lan Warehouse 3 is -12,450 kg. Reconciliation needed.',
      'al_warn_104' => isVi
          ? 'Sản lượng đã cân đạt 78.7% kế hoạch tại Kho Cái Lân 1.'
          : 'Weighed quantity reached 78.7% of plan at Cai Lan Warehouse 1.',
      _ => fallback,
    };
  }

  // User Detail & User Form
  String resetPasswordForUser(String username) => isVi
      ? 'Đặt lại mật khẩu cho @$username'
      : 'Reset password for @$username';
  String get confirmResetPasswordBtn =>
      isVi ? 'Xác nhận cấp lại mật khẩu' : 'Confirm Reset Password';
  String passwordResetSuccess(String username) => isVi
      ? 'Đã đặt lại mật khẩu cho $username.'
      : 'Password reset successfully for $username.';
  String deleteUserStep1Title(String username) => isVi
      ? 'Xác nhận xóa tài khoản $username?'
      : 'Confirm delete account $username?';
  String get deleteUserStep1Message => isVi
      ? 'Tài khoản sẽ bị vô hiệu hóa (Soft Delete) để bảo toàn lịch sử kế hoạch và phiếu cân. Tiếp tục?'
      : 'The account will be deactivated (Soft Delete) to preserve plan and slip history. Continue?';
  String get continueButton => isVi ? 'Tiếp tục' : 'Continue';
  String get deleteUserStep2Title =>
      isVi ? 'Xác nhận bước 2' : 'Step 2 Confirmation';
  String deleteUserStep2Prompt(String username) => isVi
      ? 'Nhập chính xác tên tài khoản "$username" để xóa:'
      : 'Type exact username "$username" to confirm deletion:';
  String get deletePermanentBtn =>
      isVi ? 'Xóa vĩnh viễn' : 'Delete Permanently';
  String userDeletedSuccess(String username) => isVi
      ? 'Đã xóa tài khoản $username.'
      : 'User $username deleted successfully.';
  String get usernameImmutableNote => isVi
      ? 'Tên tài khoản không thể thay đổi sau khi tạo'
      : 'Username cannot be changed after creation';
  String get usernameFormatHint => isVi
      ? 'Không dấu, không khoảng trắng, 4–30 ký tự'
      : 'Letters, numbers, ._- only, 4–30 chars';
  String get pleaseSelectRole =>
      isVi ? 'Vui lòng chọn vai trò' : 'Please select a role';
  String get loadRolesError =>
      isVi ? 'Không tải được danh sách vai trò.' : 'Failed to load roles list.';
}
