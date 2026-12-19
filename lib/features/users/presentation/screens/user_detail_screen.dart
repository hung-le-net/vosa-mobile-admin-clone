import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/l10n/app_strings.dart';
import '../../../../core/network/api_envelope.dart';
import '../../../../core/settings/app_settings_provider.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/utils/formatters.dart';
import '../../../../core/utils/validators.dart';
import '../../../../core/widgets/badges.dart';
import '../../../../core/widgets/status_views.dart';
import '../../../../core/widgets/vosa_modal.dart';
import '../../../auth/presentation/providers/auth_provider.dart';
import '../../data/users_datasource.dart';
import '../../domain/user_models.dart';
import '../providers/users_provider.dart';

class UserDetailScreen extends ConsumerStatefulWidget {
  const UserDetailScreen({super.key, required this.userId});

  final int userId;

  @override
  ConsumerState<UserDetailScreen> createState() => _UserDetailScreenState();
}

class _UserDetailScreenState extends ConsumerState<UserDetailScreen> {
  bool _processing = false;

  @override
  Widget build(BuildContext context) {
    final detailAsync = ref.watch(userDetailProvider(widget.userId));
    final currentUser = ref.watch(authProvider).user;
    final strings = AppStrings.of(ref.watch(appSettingsProvider).language);

    return Scaffold(
      appBar: AppBar(title: Text(strings.userDetailTitle)),
      body: detailAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (err, _) => ErrorRetryView(
          message: err is ApiException
              ? err.message
              : 'Không tải được thông tin người dùng.',
          onRetry: () => ref.invalidate(userDetailProvider(widget.userId)),
        ),
        data: (user) {
          final isSelf = currentUser?.id == user.id ||
              currentUser?.username.toLowerCase() ==
                  user.username.toLowerCase();

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          CircleAvatar(
                            radius: 26,
                            backgroundColor:
                                VosaColors.navy.withValues(alpha: 0.12),
                            child: Text(
                              user.fullName.characters.first.toUpperCase(),
                              style: const TextStyle(
                                fontSize: 20,
                                fontWeight: FontWeight.w700,
                                color: VosaColors.navy,
                              ),
                            ),
                          ),
                          const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  user.fullName,
                                  style: const TextStyle(
                                    fontSize: 17,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                Text(
                                  '@${user.username}',
                                  style: const TextStyle(
                                    color: VosaColors.textSecondary,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          StatusBadge(isActive: user.isActive),
                        ],
                      ),
                      const SizedBox(height: 12),
                      RoleBadge(roleCode: user.roleCode, label: user.roleName),
                      const Divider(height: 24),
                      _DetailLine(strings.emailLabel, user.email ?? '—'),
                      _DetailLine(
                        strings.senderEmailLabel,
                        user.senderEmail ?? '—',
                      ),
                      _DetailLine(strings.phoneLabel, user.phone ?? '—'),
                      _DetailLine(strings.addressLabel, user.address ?? '—'),
                      _DetailLine(
                        strings.createdAtLabel,
                        VosaFormatters.formatDateTime(user.createdAt),
                      ),
                      _DetailLine(
                        strings.updatedAtLabel,
                        VosaFormatters.formatDateTime(user.updatedAt),
                        isLast: true,
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: _processing
                    ? null
                    : () async {
                        final updated = await context.push<bool>(
                          '/users/${user.id}/edit',
                          extra: user,
                        );
                        if (updated == true) {
                          ref.invalidate(userDetailProvider(widget.userId));
                          ref.read(usersListProvider.notifier).refresh();
                        }
                      },
                icon: const Icon(Icons.edit_outlined),
                label: Text(strings.editUserAndRoleBtn),
              ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed:
                    _processing ? null : () => _showResetPasswordSheet(user),
                icon: const Icon(Icons.password_outlined),
                label: Text(strings.resetPasswordBtn),
              ),
              const SizedBox(height: 10),
                OutlinedButton.icon(
                  key: const ValueKey('user_toggle_lock_button'),
                  onPressed: (_processing || isSelf)
                      ? null
                      : () => _toggleLock(user),
                  icon: Icon(
                    user.isActive
                        ? Icons.lock_outline
                        : Icons.lock_open_outlined,
                  ),
                  label: Text(
                    user.isActive
                        ? strings.lockAccountBtn
                        : strings.unlockAccountBtn,
                  ),
                ),
              const SizedBox(height: 10),
              if (!isSelf)
                OutlinedButton.icon(
                  key: const ValueKey('user_delete_button'),
                  onPressed: _processing ? null : () => _confirmDelete(user),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: VosaColors.danger,
                    side: const BorderSide(color: VosaColors.danger),
                  ),
                  icon: const Icon(Icons.delete_outline),
                  label: Text(strings.deleteAccountBtn),
                )
              else
                Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Text(
                    strings.cannotModifySelfNote,
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 12,
                      color: VosaColors.textMuted,
                    ),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }

  Future<void> _toggleLock(ManagedUser user) async {
    final strings = AppStrings.of(ref.read(appSettingsProvider).language);
    final isLocking = user.isActive;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(
          isLocking
              ? strings.confirmLockAccountTitle(user.username)
              : strings.confirmUnlockAccountTitle(user.username),
        ),
        content: Text(
          isLocking
              ? strings.confirmLockAccountMessage
              : strings.confirmUnlockAccountMessage,
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(strings.cancelButton),
          ),
          FilledButton(
            style: isLocking
                ? FilledButton.styleFrom(backgroundColor: VosaColors.danger)
                : null,
            onPressed: () => Navigator.of(ctx).pop(true),
            child: Text(
              isLocking ? strings.lockAccountBtn : strings.unlockAccountBtn,
            ),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    setState(() => _processing = true);
    try {
      final updated =
          await ref.read(usersListProvider.notifier).toggleStatus(user);
      if (updated.isActive == user.isActive) {
        throw ApiException(
          message: strings.lockStatusNotAppliedMsg,
          type: ApiErrorType.server,
        );
      }
      ref.invalidate(userDetailProvider(widget.userId));
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            isLocking
                ? (strings.isVi
                    ? 'Đã khóa tài khoản ${user.username}. Phiên hiện hành đã bị thu hồi.'
                    : 'Account ${user.username} locked. Active sessions revoked.')
                : (strings.isVi
                    ? 'Đã mở khóa tài khoản ${user.username}.'
                    : 'Account ${user.username} unlocked.'),
          ),
        ),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message)),
      );
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(strings.lockStatusNotAppliedMsg)),
      );
    } finally {
      if (mounted) setState(() => _processing = false);
    }
  }

  Future<void> _showResetPasswordSheet(ManagedUser user) async {
    final strings = AppStrings.of(ref.read(appSettingsProvider).language);
    final formKey = GlobalKey<FormState>();
    final pwdCtrl = TextEditingController();
    final confirmCtrl = TextEditingController();

    final result = await showVosaModalSheet<bool>(
      context: context,
      builder: (ctx) => SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(
          16,
          16,
          16,
          MediaQuery.of(ctx).viewInsets.bottom + 16,
        ),
        child: Form(
          key: formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                strings.resetPasswordForUser(user.username),
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 14),
              TextFormField(
                controller: pwdCtrl,
                obscureText: true,
                decoration: InputDecoration(
                  labelText: strings.newPasswordLabel,
                  helperText: strings.changePasswordSubtitle,
                  helperMaxLines: 2,
                ),
                validator: (v) => VosaValidators.strongPassword(v, strings),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: confirmCtrl,
                obscureText: true,
                decoration:
                    InputDecoration(labelText: strings.confirmNewPasswordLabel),
                validator: (v) =>
                    VosaValidators.confirmPassword(v, pwdCtrl.text, strings),
              ),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: () async {
                  if (!(formKey.currentState?.validate() ?? false)) return;
                  try {
                    await ref
                        .read(usersDataSourceProvider)
                        .resetUserPassword(user.id, pwdCtrl.text);
                    if (ctx.mounted) Navigator.of(ctx).pop(true);
                  } on ApiException catch (e) {
                    if (ctx.mounted) {
                      ScaffoldMessenger.of(ctx).showSnackBar(
                        SnackBar(content: Text(e.message)),
                      );
                    }
                  }
                },
                child: Text(strings.confirmResetPasswordBtn),
              ),
            ],
          ),
        ),
      ),
    );

    pwdCtrl.dispose();
    confirmCtrl.dispose();

    if (result == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(strings.passwordResetSuccess(user.username)),
        ),
      );
    }
  }

  /// Two-step deletion confirmation per SPEC F2.4:
  /// Step 1 warning -> Step 2 type exact username to confirm.
  Future<void> _confirmDelete(ManagedUser user) async {
    final strings = AppStrings.of(ref.read(appSettingsProvider).language);
    final step1 = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(strings.deleteUserStep1Title(user.username)),
        content: Text(strings.deleteUserStep1Message),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: Text(strings.cancelButton),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: VosaColors.danger),
            onPressed: () => Navigator.of(ctx).pop(true),
            child: Text(strings.continueButton),
          ),
        ],
      ),
    );

    if (step1 != true || !mounted) return;

    final confirmCtrl = TextEditingController();
    final step2 = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) {
          final matches = confirmCtrl.text.trim() == user.username;
          return AlertDialog(
            title: Text(strings.deleteUserStep2Title),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  strings.deleteUserStep2Prompt(user.username),
                  style: const TextStyle(fontSize: 13.5),
                ),
                const SizedBox(height: 10),
                TextField(
                  key: const ValueKey('delete_confirm_username'),
                  controller: confirmCtrl,
                  autofocus: true,
                  onChanged: (_) => setDialogState(() {}),
                  decoration: InputDecoration(
                    hintText: user.username,
                  ),
                ),
              ],
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(ctx).pop(false),
                child: Text(strings.cancelButton),
              ),
              FilledButton(
                key: const ValueKey('delete_confirm_submit'),
                style:
                    FilledButton.styleFrom(backgroundColor: VosaColors.danger),
                onPressed: matches ? () => Navigator.of(ctx).pop(true) : null,
                child: Text(strings.deletePermanentBtn),
              ),
            ],
          );
        },
      ),
    );
    confirmCtrl.dispose();

    if (step2 != true || !mounted) return;

    setState(() => _processing = true);
    try {
      await ref.read(usersListProvider.notifier).deleteUser(user.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(strings.userDeletedSuccess(user.username))),
      );
      context.pop(true);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _processing = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message)),
      );
    }
  }
}

class _DetailLine extends StatelessWidget {
  const _DetailLine(this.label, this.value, {this.isLast = false});

  final String label;
  final String value;
  final bool isLast;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: isLast ? 0 : 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 130,
            child: Text(
              label,
              style: const TextStyle(
                fontSize: 13,
                color: VosaColors.textSecondary,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(
                fontSize: 13.5,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

