import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../features/auth/data/auth_repository.dart';
import '../../features/auth/domain/auth_models.dart';
import '../../features/auth/presentation/providers/auth_provider.dart';
import '../../features/dashboard/data/dashboard_datasource.dart';
import '../../features/dashboard/domain/dashboard_models.dart';
import '../network/api_envelope.dart';
import '../network/dio_client.dart';
import '../network/shared_snapshot_cache.dart';
import '../settings/app_settings_provider.dart';
import '../storage/prefs_service.dart';

class AlertPollResult {
  const AlertPollResult({
    required this.currentAlerts,
    required this.planRecords,
  });

  /// Overload and negative stock alerts computed from live snapshots.
  final List<OperationalAlert> currentAlerts;

  /// Recent plans across all states used to detect status transitions.
  final List<PlanStatusRecord> planRecords;
}

abstract class AlertPollDataSource {
  Future<AlertPollResult> pollAlerts();
}

class LegacyAlertPollDataSource implements AlertPollDataSource {
  LegacyAlertPollDataSource(this._dio);

  final Dio _dio;

  @override
  Future<AlertPollResult> pollAlerts() async {
    final cache = SharedSnapshotCache.forDio(_dio);
    final activePlansFuture = cache.fetchActivePlans(_dio);
    final recentPlansFuture = _fetchRecentPlans();
    final statusFuture = cache.fetchWarehouseStatus7d(_dio);

    final responses = await Future.wait<dynamic>([
      activePlansFuture,
      recentPlansFuture,
      statusFuture,
    ]);

    final activePlansRes = responses[0] as Response<dynamic>;
    final planRecords = responses[1] as List<PlanStatusRecord>;
    final statusRes = responses[2] as Response<dynamic>;

    final activePlans = ApiEnvelopeParser.parse<List<ActivePlan>>(
      activePlansRes.data,
      (payload) {
        final list = payload is List ? payload : const [];
        return list
            .whereType<Map>()
            .map((m) => LegacyDashboardDataSource.mapLegacyPlan(
                  Map<String, dynamic>.from(m),
                ))
            .toList(growable: false);
      },
    ).data;

    final statusMap = ApiEnvelopeParser.parse<Map<String, dynamic>>(
      statusRes.data,
      (payload) => Map<String, dynamic>.from(payload as Map),
    ).data;

    final currentAlerts =
        LegacyDashboardDataSource.synthesizeAlerts(activePlans, statusMap);

    return AlertPollResult(
      currentAlerts: currentAlerts,
      planRecords: planRecords,
    );
  }

  Future<List<PlanStatusRecord>> _fetchRecentPlans() async {
    Response<dynamic> res;
    try {
      res = await _dio.post<dynamic>(
        '/w-transport-order/search',
        data: {
          'pagination': {'page': 1, 'per_page': 20},
          'sort': {'column': 'updated_at', 'type': 'DESC'},
        },
      );
    } catch (_) {
      res = await _dio.post<dynamic>(
        '/w-transport-order/search',
        data: {
          'pagination': {'page': 1, 'per_page': 20},
        },
      );
    }

    return ApiEnvelopeParser.parse<List<PlanStatusRecord>>(
      res.data,
      (payload) {
        final list = payload is List ? payload : const [];
        return list
            .whereType<Map>()
            .map((m) => LegacyDashboardDataSource.mapPlanStatusRecord(
                  Map<String, dynamic>.from(m),
                ))
            .whereType<PlanStatusRecord>()
            .toList(growable: false);
      },
    ).data;
  }
}

final alertPollDataSourceProvider = Provider<AlertPollDataSource>((ref) {
  return LegacyAlertPollDataSource(ref.watch(dioProvider));
});

final alertPollIntervalProvider = Provider<Duration>(
  (_) => const Duration(minutes: 2),
);

class AlertPreferencesNotifier extends Notifier<AlertPreferencesState> {
  bool _hasExplicitUpdate = false;

  @override
  AlertPreferencesState build() {
    _hasExplicitUpdate = false;
    Future.microtask(() => loadFromStorage(force: false));
    return const AlertPreferencesState();
  }

  Future<void> loadFromStorage({bool force = true}) async {
    final loaded =
        await ref.read(authRepositoryProvider).fetchNotificationSettings();
    if (!ref.mounted) return;
    if (!force && _hasExplicitUpdate) return;
    state = loaded;
  }

  Future<void> update(AlertPreferencesState next) async {
    _hasExplicitUpdate = true;
    final previous = state;
    state = next;
    try {
      await ref.read(authRepositoryProvider).updateNotificationSettings(next);
    } catch (e) {
      if (ref.mounted) {
        state = previous;
      }
      rethrow;
    }
  }

  void resetToDefaults() {
    _hasExplicitUpdate = false;
    state = const AlertPreferencesState();
  }
}

final alertPreferencesProvider =
    NotifierProvider<AlertPreferencesNotifier, AlertPreferencesState>(
  AlertPreferencesNotifier.new,
);

bool isAlertEnabled(AlertPreferencesState prefs, AlertType type) {
  return switch (type) {
    AlertType.overload => prefs.overloadAlert,
    AlertType.planStatus => prefs.planStatusAlert,
    AlertType.negativeStock => prefs.negativeStockAlert,
  };
}

List<OperationalAlert> filterAlertsByPreferences(
  List<OperationalAlert> alerts,
  AlertPreferencesState prefs,
) {
  return alerts
      .where((a) => isAlertEnabled(prefs, a.type))
      .toList(growable: false);
}

class InAppNotificationState {
  const InAppNotificationState({
    this.alerts = const [],
    this.readIds = const {},
    this.incomingAlert,
    this.incomingSequence = 0,
    this.lastCheckedAt,
    this.isPolling = false,
  });

  final List<OperationalAlert> alerts;
  final Set<String> readIds;
  final OperationalAlert? incomingAlert;
  final int incomingSequence;
  final DateTime? lastCheckedAt;
  final bool isPolling;

  int get unreadCount => alerts.where((a) => !readIds.contains(a.id)).length;

  List<OperationalAlert> get unreadAlerts =>
      alerts.where((a) => !readIds.contains(a.id)).toList(growable: false);

  bool isRead(String alertId) => readIds.contains(alertId);

  InAppNotificationState copyWith({
    List<OperationalAlert>? alerts,
    Set<String>? readIds,
    OperationalAlert? incomingAlert,
    bool clearIncomingAlert = false,
    int? incomingSequence,
    DateTime? lastCheckedAt,
    bool clearLastCheckedAt = false,
    bool? isPolling,
  }) {
    return InAppNotificationState(
      alerts: alerts ?? this.alerts,
      readIds: readIds ?? this.readIds,
      incomingAlert:
          clearIncomingAlert ? null : (incomingAlert ?? this.incomingAlert),
      incomingSequence: incomingSequence ?? this.incomingSequence,
      lastCheckedAt:
          clearLastCheckedAt ? null : (lastCheckedAt ?? this.lastCheckedAt),
      isPolling: isPolling ?? this.isPolling,
    );
  }
}

class InAppNotificationController extends Notifier<InAppNotificationState> {
  static const int _maxPlanStatusHistory = 50;
  static const int _maxTrackedPlanStates = 300;
  static const Duration _resumePollCooldown = Duration(seconds: 15);

  Timer? _timer;
  AlertPreferencesState _prefs = const AlertPreferencesState();
  AppLanguage _language = AppLanguage.vi;
  List<OperationalAlert> _currentAlerts = const [];
  List<OperationalAlert> _planStatusAlerts = const [];
  Set<String> _readIds = <String>{};
  final Set<String> _announcedIds = <String>{};
  bool _hasCompletedInitialPoll = false;
  bool _bootstrapped = false;
  bool _isForeground = true;
  bool _pollInFlight = false;

  @override
  InAppNotificationState build() {
    ref.onDispose(() {
      _timer?.cancel();
      _timer = null;
    });

    _prefs = ref.read(alertPreferencesProvider);
    _language = ref.read(appSettingsProvider).language;

    ref.listen<AlertPreferencesState>(alertPreferencesProvider, (_, next) {
      _prefs = next;
      _recomputeVisibleAlerts();
    });

    ref.listen<AppSettingsState>(appSettingsProvider, (_, next) {
      _language = next.language;
    });

    ref.listen<AuthSessionState>(authProvider, (prev, next) {
      _handleAuthChange(prev?.status, next.status);
    });

    Future.microtask(_bootstrap);
    return const InAppNotificationState();
  }

  Future<void> _bootstrap() async {
    if (_bootstrapped || !ref.mounted) return;
    _bootstrapped = true;

    final prefsService = ref.read(prefsServiceProvider);
    final savedReadIds = await prefsService.readReadAlertIds();
    final savedPlanAlertsRaw = await prefsService.readPlanStatusAlerts();
    if (!ref.mounted) return;

    _readIds = savedReadIds;
    _planStatusAlerts = savedPlanAlertsRaw
        .map(alertFromMap)
        .whereType<OperationalAlert>()
        .toList(growable: false);
    _announcedIds.addAll(savedReadIds);
    _recomputeVisibleAlerts();

    if (ref.read(authProvider).status == AuthStatus.authenticated) {
      _startPolling();
      await pollNow();
    }
  }

  void _handleAuthChange(AuthStatus? prev, AuthStatus next) {
    if (next == AuthStatus.authenticated) {
      ref.read(alertPreferencesProvider.notifier).loadFromStorage();
      _startPolling();
      if (prev != AuthStatus.authenticated) {
        pollNow();
      }
      return;
    }

    _stopPolling();
    if (next == AuthStatus.unauthenticated) {
      _currentAlerts = const [];
      _planStatusAlerts = const [];
      _readIds = <String>{};
      _announcedIds.clear();
      _hasCompletedInitialPoll = false;
      ref.read(alertPreferencesProvider.notifier).resetToDefaults();
      state = const InAppNotificationState();
    }
  }

  void onAppLifecycleChanged(AppLifecycleState lifecycleState) {
    switch (lifecycleState) {
      case AppLifecycleState.resumed:
        _isForeground = true;
        if (ref.read(authProvider).status == AuthStatus.authenticated) {
          _startPolling();
          final lastChecked = state.lastCheckedAt;
          if (lastChecked == null ||
              DateTime.now().difference(lastChecked) >= _resumePollCooldown) {
            pollNow();
          }
        }
      case AppLifecycleState.inactive:
      case AppLifecycleState.hidden:
      case AppLifecycleState.paused:
      case AppLifecycleState.detached:
        _isForeground = false;
        _stopPolling();
    }
  }

  void _startPolling() {
    if (!_isForeground) return;
    if (_timer != null && _timer!.isActive) return;
    final interval = ref.read(alertPollIntervalProvider);
    _timer = Timer.periodic(interval, (_) {
      pollNow();
    });
  }

  void _stopPolling() {
    _timer?.cancel();
    _timer = null;
  }

  Future<void> pollNow() async {
    if (_pollInFlight || !ref.mounted) return;
    if (ref.read(authProvider).status != AuthStatus.authenticated) return;

    _pollInFlight = true;
    state = state.copyWith(isPolling: true);

    try {
      final result = await ref.read(alertPollDataSourceProvider).pollAlerts();
      if (!ref.mounted) return;

      final prefsService = ref.read(prefsServiceProvider);
      final prevSnapshot = await prefsService.readPlanStatesSnapshot();
      if (!ref.mounted) return;

      final detection = detectPlanStatusChanges(
        previousSnapshot: prevSnapshot,
        records: result.planRecords,
        lastCheckedAt: state.lastCheckedAt,
        language: _language,
      );

      await prefsService.savePlanStatesSnapshot(detection.nextSnapshot);
      if (!ref.mounted) return;

      if (detection.newAlerts.isNotEmpty) {
        final mergedById = <String, OperationalAlert>{
          for (final a in detection.newAlerts) a.id: a,
          for (final a in _planStatusAlerts) a.id: a,
        };
        _planStatusAlerts = mergedById.values
            .take(_maxPlanStatusHistory)
            .toList(growable: false);
        await prefsService.savePlanStatusAlerts(
          _planStatusAlerts.map(alertToMap).toList(growable: false),
        );
        if (!ref.mounted) return;
      }

      _currentAlerts = result.currentAlerts;

      if (!_hasCompletedInitialPoll) {
        // Seed ongoing overload/negative-stock alerts without interrupting app
        // launch, while still popping banners for newly detected plan changes.
        for (final a in _currentAlerts) {
          _announcedIds.add(a.id);
        }
        _hasCompletedInitialPoll = true;
      }

      final visible = _mergedVisibleAlerts();
      final nextIncoming = _pickNewIncomingAlert(visible);
      if (nextIncoming != null) {
        _announcedIds.add(nextIncoming.id);
      }

      state = state.copyWith(
        alerts: visible,
        readIds: Set<String>.from(_readIds),
        incomingAlert: nextIncoming,
        incomingSequence: nextIncoming != null
            ? state.incomingSequence + 1
            : state.incomingSequence,
        lastCheckedAt: DateTime.now(),
        isPolling: false,
      );
    } catch (_) {
      if (!ref.mounted) return;
      state = state.copyWith(isPolling: false);
    } finally {
      _pollInFlight = false;
    }
  }

  /// Synchronizes overload & negative-stock alerts already loaded by
  /// [DashboardScreen] so the notification bell updates immediately on pull-to-refresh
  /// and in widget tests.
  void syncFromDashboardAlerts(List<OperationalAlert> dashboardAlerts) {
    _currentAlerts = dashboardAlerts
        .where((a) => a.type != AlertType.planStatus)
        .toList(growable: false);

    if (!_hasCompletedInitialPoll) {
      for (final a in _currentAlerts) {
        _announcedIds.add(a.id);
      }
      _hasCompletedInitialPoll = true;
    }

    final visible = _mergedVisibleAlerts();
    final nextIncoming = _pickNewIncomingAlert(visible);
    if (nextIncoming != null) {
      _announcedIds.add(nextIncoming.id);
    }

    state = state.copyWith(
      alerts: visible,
      readIds: Set<String>.from(_readIds),
      incomingAlert: nextIncoming,
      incomingSequence: nextIncoming != null
          ? state.incomingSequence + 1
          : state.incomingSequence,
      lastCheckedAt: DateTime.now(),
    );
  }

  List<OperationalAlert> _mergedVisibleAlerts() {
    final combined = <String, OperationalAlert>{};
    for (final a in _planStatusAlerts) {
      if (isAlertEnabled(_prefs, a.type)) {
        combined[a.id] = a;
      }
    }
    for (final a in _currentAlerts) {
      if (isAlertEnabled(_prefs, a.type)) {
        combined[a.id] = a;
      }
    }
    final list = combined.values.toList(growable: false);
    list.sort((a, b) {
      final byTime = (b.createdAt ?? DateTime(2000))
          .compareTo(a.createdAt ?? DateTime(2000));
      if (byTime != 0) return byTime;
      return a.severity.index.compareTo(b.severity.index);
    });
    return list;
  }

  OperationalAlert? _pickNewIncomingAlert(List<OperationalAlert> visible) {
    for (final alert in visible) {
      if (!_readIds.contains(alert.id) && !_announcedIds.contains(alert.id)) {
        return alert;
      }
    }
    return null;
  }

  void _recomputeVisibleAlerts() {
    final visible = _mergedVisibleAlerts();
    final keepIncoming = state.incomingAlert != null &&
        isAlertEnabled(_prefs, state.incomingAlert!.type);
    state = state.copyWith(
      alerts: visible,
      readIds: Set<String>.from(_readIds),
      clearIncomingAlert: !keepIncoming,
    );
  }

  Future<void> markAsRead(String alertId) async {
    _announcedIds.add(alertId);
    if (_readIds.contains(alertId)) return;
    _readIds = {..._readIds, alertId};
    state = state.copyWith(readIds: Set<String>.from(_readIds));
    await ref.read(prefsServiceProvider).saveReadAlertIds(_readIds);
  }

  Future<void> markAllAsRead() async {
    final allIds = state.alerts.map((a) => a.id).toSet();
    _announcedIds.addAll(allIds);
    if (allIds.isEmpty || _readIds.containsAll(allIds)) return;
    _readIds = {..._readIds, ...allIds};
    state = state.copyWith(
      readIds: Set<String>.from(_readIds),
      clearIncomingAlert: true,
    );
    await ref.read(prefsServiceProvider).saveReadAlertIds(_readIds);
  }

  void dismissBanner() {
    if (state.incomingAlert != null) {
      state = state.copyWith(clearIncomingAlert: true);
    }
  }

  /// Pure detector comparing [records] against [previousSnapshot] to emit
  /// alerts when a transport plan transitions to Open (`1`) or Completed (`3`).
  static ({
    Map<int, int> nextSnapshot,
    List<OperationalAlert> newAlerts,
  }) detectPlanStatusChanges({
    required Map<int, int>? previousSnapshot,
    required List<PlanStatusRecord> records,
    DateTime? lastCheckedAt,
    AppLanguage language = AppLanguage.vi,
  }) {
    if (previousSnapshot == null) {
      final seeded = <int, int>{
        for (final r in records) r.id: r.state,
      };
      return (nextSnapshot: seeded, newAlerts: const []);
    }

    final nextSnapshot = Map<int, int>.from(previousSnapshot);
    final newAlerts = <OperationalAlert>[];
    final isVi = language == AppLanguage.vi;

    for (final r in records) {
      final prev = previousSnapshot[r.id];
      nextSnapshot[r.id] = r.state;

      final isOpen = r.state == 1;
      final isCompleted = r.state == 3;
      if (!isOpen && !isCompleted) continue;

      final transitioned = prev != null && prev != r.state;
      final newlyOpened = prev == null && isOpen;
      final newlyCompleted = prev == null &&
          isCompleted &&
          r.updatedAt != null &&
          lastCheckedAt != null &&
          r.updatedAt!.isAfter(
            lastCheckedAt.subtract(const Duration(minutes: 5)),
          );

      if (!transitioned && !newlyOpened && !newlyCompleted) continue;

      final ts = r.updatedAt?.millisecondsSinceEpoch ?? 0;
      final title = isOpen
          ? (isVi
              ? 'Kế hoạch chuyển sang Mở (${r.orderCode})'
              : 'Plan Opened (${r.orderCode})')
          : (isVi
              ? 'Kế hoạch đã Kết thúc (${r.orderCode})'
              : 'Plan Completed (${r.orderCode})');
      final description = isOpen
          ? (isVi
              ? 'Kế hoạch ${r.orderCode} tại ${r.warehouseName} vừa chuyển sang trạng thái Mở.'
              : 'Transport plan ${r.orderCode} at ${r.warehouseName} changed to Open.')
          : (isVi
              ? 'Kế hoạch ${r.orderCode} tại ${r.warehouseName} đã chuyển sang trạng thái Kết thúc.'
              : 'Transport plan ${r.orderCode} at ${r.warehouseName} changed to Completed.');

      newAlerts.add(
        OperationalAlert(
          id: 'plan_status_${r.id}_${r.state}_$ts',
          severity: AlertSeverity.medium,
          type: AlertType.planStatus,
          title: title,
          description: description,
          referenceCode: r.orderCode,
          warehouseName: r.warehouseName,
          createdAt: r.updatedAt ?? DateTime.now(),
        ),
      );
    }

    if (nextSnapshot.length > _maxTrackedPlanStates) {
      final keysToRemove =
          nextSnapshot.keys.take(nextSnapshot.length - _maxTrackedPlanStates).toList();
      for (final k in keysToRemove) {
        nextSnapshot.remove(k);
      }
    }

    return (nextSnapshot: nextSnapshot, newAlerts: newAlerts);
  }

  static Map<String, dynamic> alertToMap(OperationalAlert alert) {
    return {
      'id': alert.id,
      'severity': alert.severity.name,
      'type': alert.type.name,
      'title': alert.title,
      'description': alert.description,
      'referenceCode': alert.referenceCode,
      'warehouseName': alert.warehouseName,
      'createdAt': alert.createdAt?.toIso8601String(),
    };
  }

  static OperationalAlert? alertFromMap(Map<String, dynamic> map) {
    final id = map['id']?.toString() ?? '';
    if (id.isEmpty) return null;
    final severityName = map['severity']?.toString();
    final typeName = map['type']?.toString();
    final severity = AlertSeverity.values.firstWhere(
      (s) => s.name == severityName,
      orElse: () => AlertSeverity.medium,
    );
    final type = AlertType.values.firstWhere(
      (t) => t.name == typeName,
      orElse: () => AlertType.planStatus,
    );
    final rawCreatedAt = map['createdAt']?.toString();
    return OperationalAlert(
      id: id,
      severity: severity,
      type: type,
      title: map['title']?.toString() ?? '',
      description: map['description']?.toString() ?? '',
      referenceCode: map['referenceCode']?.toString() ?? '—',
      warehouseName: map['warehouseName']?.toString() ?? '—',
      createdAt: rawCreatedAt == null ? null : DateTime.tryParse(rawCreatedAt),
    );
  }
}

final inAppNotificationProvider =
    NotifierProvider<InAppNotificationController, InAppNotificationState>(
  InAppNotificationController.new,
);

