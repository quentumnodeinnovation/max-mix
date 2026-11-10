import 'package:flutter_test/flutter_test.dart';
import 'package:max_mix_app/main.dart';

void main() {
  testWidgets('MaxMixApp smoke test', (WidgetTester tester) async {
    await tester.pumpWidget(const MaxMixApp());
    expect(find.text('Max & Mix'), findsWidgets);
  });
}
