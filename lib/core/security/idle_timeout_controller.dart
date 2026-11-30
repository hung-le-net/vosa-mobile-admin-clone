import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/app_env.dart';

class IdleTimeoutNotifier extends Notifier<bool> {
  Timer? _timer;
  DateTime _lastInteraction = DateTime.now();
  bool _enabled = false;

  @override
  bool build() {
    ref.onDispose(() {
      _timer?.cancel();
    });
    return false;
  }

  void setMonitoringEnabled(bool enabled) {
    _enabled = enabled;
    if (!enabled) {
      _timer?.cancel();
      if (state) state = false;
      return;
    }
    recordActivity();
  }

  void recordActivity() {
    if (!_enabled || state) return;
    _lastInteraction = DateTime.now();
    _restartTimer();
  }

  void lockNow() {
    if (!_enabled) return;
    _timer?.cancel();
    state = true;
  }

  void unlock() {
    state = false;
    _lastInteraction = DateTime.now();
    if (_enabled) {
      _restartTimer();
    }
  }

  void checkAfterResume() {
    if (!_enabled || state) return;
    final elapsed = DateTime.now().difference(_lastInteraction);
    if (elapsed >= AppEnv.idleTimeout) {
      lockNow();
    } else {
      _restartTimer(remaining: AppEnv.idleTimeout - elapsed);
    }
  }

  void _restartTimer({Duration? remaining}) {
    _timer?.cancel();
    _timer = Timer(remaining ?? AppEnv.idleTimeout, lockNow);
  }
}

final idleTimeoutProvider = NotifierProvider<IdleTimeoutNotifier, bool>(
  IdleTimeoutNotifier.new,
);

/// Listens to pointer events and app lifecycle resume to enforce 15-minute idle timeout.
class IdleTimeoutScope extends ConsumerStatefulWidget {
  const IdleTimeoutScope({super.key, required this.child});

  final Widget child;

  @override
  ConsumerState<IdleTimeoutScope> createState() => _IdleTimeoutScopeState();
}

class _IdleTimeoutScopeState extends ConsumerState<IdleTimeoutScope>
    with WidgetsBindingObserver {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      ref.read(idleTimeoutProvider.notifier).checkAfterResume();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Listener(
      behavior: HitTestBehavior.translucent,
      onPointerDown: (_) =>
          ref.read(idleTimeoutProvider.notifier).recordActivity(),
      onPointerMove: (_) =>
          ref.read(idleTimeoutProvider.notifier).recordActivity(),
      child: widget.child,
    );
  }
}

