import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'providers/distributor_provider.dart';
import 'screens/login_screen.dart';
import 'screens/main_shell_screen.dart';
import 'screens/splash_screen.dart';

void main() {
  runApp(const RedyonApp());
}

class RedyonApp extends StatelessWidget {
  final bool forceLogoutOnStart;

  const RedyonApp({super.key, this.forceLogoutOnStart = false});

  @override
  Widget build(BuildContext context) {
    return ChangeNotifierProvider(
      create: (_) => DistributorProvider()..init(forceLogout: forceLogoutOnStart),
      child: MaterialApp(
        title: 'REDYON',
        debugShowCheckedModeBanner: false,
        theme: ThemeData(
          useMaterial3: true,
          colorSchemeSeed: const Color(0xFF0F172A),
          scaffoldBackgroundColor: const Color(0xFFF4F6FA),
          textTheme: const TextTheme(
            titleLarge: TextStyle(fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
            titleMedium: TextStyle(fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
            titleSmall: TextStyle(fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
            bodyMedium: TextStyle(fontWeight: FontWeight.w400, color: Color(0xFF334155)),
            bodySmall: TextStyle(fontWeight: FontWeight.w400, color: Color(0xFF64748B)),
          ),
        ),
        home: const _RootGate(),
      ),
    );
  }
}

class _RootGate extends StatefulWidget {
  const _RootGate();

  @override
  State<_RootGate> createState() => _RootGateState();
}

class _RootGateState extends State<_RootGate> {
  bool _splashCompleted = false;

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();

    if (!_splashCompleted || !provider.isInitialized) {
      return SplashScreen(
        onFinished: () {
          if (mounted) {
            setState(() => _splashCompleted = true);
          }
        },
      );
    }

    return AnimatedSwitcher(
      duration: const Duration(milliseconds: 350),
      child: provider.isAuthenticated ? const MainShellScreen() : const LoginScreen(),
    );
  }
}

typedef MaxMixApp = RedyonApp;

