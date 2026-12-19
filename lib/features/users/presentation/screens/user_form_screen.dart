import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/l10n/app_strings.dart';
import '../../../../core/network/api_envelope.dart';
import '../../../../core/settings/app_settings_provider.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/validators.dart';
import '../../../roles/data/roles_datasource.dart';
import '../../../roles/domain/role_models.dart';
import '../../data/users_datasource.dart';
import '../../domain/user_models.dart';
import '../providers/users_provider.dart';

class UserFormScreen extends ConsumerStatefulWidget {
  const UserFormScreen({super.key, this.existingUser});

  final ManagedUser? existingUser;

  bool get isEdit => existingUser != null;

  @override
  ConsumerState<UserFormScreen> createState() => _UserFormScreenState();
}

class _UserFormScreenState extends ConsumerState<UserFormScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _firstNameCtrl;
  late final TextEditingController _lastNameCtrl;
  late final TextEditingController _usernameCtrl;
  late final TextEditingController _passwordCtrl;
  late final TextEditingController _emailCtrl;
  late final TextEditingController _senderEmailCtrl;
  late final TextEditingController _phoneCtrl;
  late final TextEditingController _addressCtrl;

  RoleInfo? _selectedRole;
  bool _obscurePassword = true;
  bool _submitting = false;
  String? _formError;
  String? _usernameConflictError;

  @override
  void initState() {
    super.initState();
    final u = widget.existingUser;
    _firstNameCtrl = TextEditingController(text: u?.firstName ?? '');
    _lastNameCtrl = TextEditingController(text: u?.lastName ?? '');
    _usernameCtrl = TextEditingController(text: u?.username ?? '');
    _passwordCtrl = TextEditingController();
    _emailCtrl = TextEditingController(text: u?.email ?? '');
    _senderEmailCtrl = TextEditingController(text: u?.senderEmail ?? '');
    _phoneCtrl = TextEditingController(text: u?.phone ?? '');
    _addressCtrl = TextEditingController(text: u?.address ?? '');
  }

  @override
  void dispose() {
    _firstNameCtrl.dispose();
    _lastNameCtrl.dispose();
    _usernameCtrl.dispose();
    _passwordCtrl.dispose();
    _emailCtrl.dispose();
    _senderEmailCtrl.dispose();
    _phoneCtrl.dispose();
    _addressCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit(List<RoleInfo> roles) async {
    setState(() {
      _formError = null;
      _usernameConflictError = null;
    });
    if (!(_formKey.currentState?.validate() ?? false)) return;
    final role = _selectedRole ??
        roles.where((r) => r.code == widget.existingUser?.roleCode).firstOrNull;
    if (role == null) {
      setState(() => _formError = 'Vui lòng chọn vai trò cho tài khoản.');
      return;
    }

    setState(() => _submitting = true);
    try {
      final ds = ref.read(usersDataSourceProvider);
      if (widget.isEdit) {
        await ds.updateUser(
          widget.existingUser!.id,
          UpdateUserInput(
            firstName: _firstNameCtrl.text,
            lastName: _lastNameCtrl.text,
            roleId: role.id,
            roleCode: role.code,
            email: _emailCtrl.text,
            senderEmail: _senderEmailCtrl.text,
            phone: _phoneCtrl.text,
            address: _addressCtrl.text,
          ),
        );
      } else {
        await ds.createUser(
          CreateUserInput(
            firstName: _firstNameCtrl.text,
            lastName: _lastNameCtrl.text,
            username: _usernameCtrl.text,
            password: _passwordCtrl.text,
            roleId: role.id,
            roleCode: role.code,
            email: _emailCtrl.text,
            senderEmail: _senderEmailCtrl.text,
            phone: _phoneCtrl.text,
            address: _addressCtrl.text,
          ),
        );
      }
      ref.read(usersListProvider.notifier).refresh();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            widget.isEdit
                ? 'Đã cập nhật tài khoản và đồng bộ phân quyền.'
                : 'Tạo mới tài khoản thành công.',
          ),
        ),
      );
      context.pop(true);
    } on ApiException catch (e) {
      setState(() {
        _submitting = false;
        if (e.type == ApiErrorType.conflict || e.statusCode == 409) {
          _usernameConflictError = e.message;
        } else {
          _formError = e.message;
        }
      });
    } catch (_) {
      setState(() {
        _submitting = false;
        _formError = 'Không thể lưu thông tin tài khoản.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final rolesAsync = ref.watch(rolesMatrixProvider);
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);

    return Scaffold(
      appBar: AppBar(
        title: Text(
          widget.isEdit ? strings.editAccountTitle : strings.createAccountTitle,
        ),
      ),
      body: rolesAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(
          child: Text(strings.loadRolesError),
        ),
        data: (roles) {
          _selectedRole ??= widget.isEdit
              ? roles
                  .where((r) =>
                      r.id == widget.existingUser?.roleId ||
                      r.code == widget.existingUser?.roleCode)
                  .firstOrNull
              : null;

          return Column(
            children: [
              Expanded(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.all(16),
                  child: Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Form(
                        key: _formKey,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                      if (_formError != null) ...[
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: VosaColors.dangerSoft,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Text(
                            _formError!,
                            style: const TextStyle(
                              color: VosaColors.danger,
                              fontSize: 13,
                            ),
                          ),
                        ),
                        const SizedBox(height: 14),
                      ],
                      Row(
                        children: [
                          Expanded(
                            child: TextFormField(
                              key: const ValueKey('user_form_fname'),
                              controller: _firstNameCtrl,
                              maxLength: 50,
                              decoration: InputDecoration(
                                labelText: strings.firstNameLabel,
                                counterText: '',
                              ),
                              validator: (v) =>
                                  VosaValidators.maxLengthName(v, strings.firstNameLabel, strings: strings),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: TextFormField(
                              key: const ValueKey('user_form_lname'),
                              controller: _lastNameCtrl,
                              maxLength: 50,
                              decoration: InputDecoration(
                                labelText: strings.lastNameLabel,
                                counterText: '',
                              ),
                              validator: (v) =>
                                  VosaValidators.maxLengthName(v, strings.lastNameLabel, strings: strings),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        key: const ValueKey('user_form_username'),
                        controller: _usernameCtrl,
                        enabled: !widget.isEdit,
                        autocorrect: false,
                        decoration: InputDecoration(
                          labelText: strings.usernameInputLabel,
                          errorText: _usernameConflictError,
                          helperText: widget.isEdit
                              ? strings.usernameImmutableNote
                              : strings.usernameFormatHint,
                        ),
                        validator: widget.isEdit
                            ? null
                            : (v) => VosaValidators.username(v, strings),
                      ),
                      if (!widget.isEdit) ...[
                        const SizedBox(height: 14),
                        TextFormField(
                          key: const ValueKey('user_form_password'),
                          controller: _passwordCtrl,
                          obscureText: _obscurePassword,
                          decoration: InputDecoration(
                            labelText: strings.passwordInputLabel,
                            helperText: strings.changePasswordSubtitle,
                            helperMaxLines: 2,
                            suffixIcon: IconButton(
                              icon: Icon(
                                _obscurePassword
                                    ? Icons.visibility_outlined
                                    : Icons.visibility_off_outlined,
                              ),
                              onPressed: () => setState(
                                () => _obscurePassword = !_obscurePassword,
                              ),
                            ),
                          ),
                          validator: (v) => VosaValidators.strongPassword(v, strings),
                        ),
                      ],
                      const SizedBox(height: 14),
                      DropdownButtonFormField<RoleInfo>(
                        key: const ValueKey('user_form_role'),
                        initialValue: _selectedRole,
                        isExpanded: true,
                        decoration: InputDecoration(
                          labelText: strings.roleInputLabel,
                        ),
                        items: roles
                            .map(
                              (r) => DropdownMenuItem(
                                value: r,
                                child: Text(
                                  '${strings.roleLabel(r.code, r.name)} (${r.code})',
                                ),
                              ),
                            )
                            .toList(),
                        onChanged: (r) => setState(() => _selectedRole = r),
                        validator: (v) =>
                            v == null ? strings.pleaseSelectRole : null,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _emailCtrl,
                        keyboardType: TextInputType.emailAddress,
                        decoration:
                            InputDecoration(labelText: strings.emailLabel),
                        validator: VosaValidators.optionalEmail,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _senderEmailCtrl,
                        keyboardType: TextInputType.emailAddress,
                        decoration: InputDecoration(
                          labelText: strings.senderEmailLabel,
                        ),
                        validator: VosaValidators.optionalEmail,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _phoneCtrl,
                        keyboardType: TextInputType.phone,
                        decoration: InputDecoration(
                          labelText: strings.phoneLabel,
                        ),
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _addressCtrl,
                        maxLines: 2,
                        decoration: InputDecoration(
                          labelText: strings.addressLabel,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
        SafeArea(
          top: false,
          child: Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
            decoration: BoxDecoration(
              color: Theme.of(context).cardColor,
              border: Border(
                top: BorderSide(
                  color: Theme.of(context).dividerColor.withValues(alpha: 0.4),
                ),
              ),
            ),
            child: FilledButton(
              key: const ValueKey('user_form_submit'),
              onPressed: _submitting ? null : () => _submit(roles),
              child: _submitting
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : Text(
                      widget.isEdit
                          ? strings.saveChangesBtn
                          : strings.createUserBtn,
                    ),
            ),
          ),
        ),
      ],
    );
        },
      ),
    );
  }
}

