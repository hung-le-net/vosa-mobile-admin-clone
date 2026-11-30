import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

final connectivityStreamProvider = StreamProvider<bool>((ref) {
  final connectivity = Connectivity();

  bool isOnline(List<ConnectivityResult> results) =>
      results.any((r) => r != ConnectivityResult.none);

  final controller = StreamController<bool>();

  connectivity.checkConnectivity().then((initial) {
    if (!controller.isClosed) controller.add(isOnline(initial));
  }).catchError((_) {
    if (!controller.isClosed) controller.add(true);
  });

  final sub = connectivity.onConnectivityChanged.listen(
    (results) {
      if (!controller.isClosed) controller.add(isOnline(results));
    },
    onError: (_) {
      if (!controller.isClosed) controller.add(true);
    },
  );

  ref.onDispose(() {
    sub.cancel();
    controller.close();
  });

  return controller.stream.distinct();
});

