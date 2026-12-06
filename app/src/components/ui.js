import { ActivityIndicator, Alert, Platform, Pressable, RefreshControl, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { router } from 'expo-router';
import { C } from '../lib/theme';

export function notify(title, msg) {
  if (Platform.OS === 'web') window.alert(msg ? `${title}\n\n${msg}` : title);
  else Alert.alert(title, msg);
}
export function confirmAsk(title, msg, onYes) {
  if (Platform.OS === 'web') {
    if (window.confirm(msg ? `${title}\n\n${msg}` : title)) onYes();
  } else Alert.alert(title, msg, [{ text: 'Cancel', style: 'cancel' }, { text: 'Yes', onPress: onYes }]);
}

export function Header({ title, sub, right, back, dark = true }) {
  const insets = useSafeAreaInsets();
  return (
    <View style={[s.header, { paddingTop: insets.top + 12, backgroundColor: dark ? C.ink : C.cream }]}>
      <View style={{ flexDirection: 'row', alignItems: 'center' }}>
        {back ? (
          <Pressable onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))} hitSlop={12} style={{ marginRight: 10 }}>
            <Text style={{ color: dark ? '#fff' : C.ink, fontSize: 22 }}>‹</Text>
          </Pressable>
        ) : null}
        <View style={{ flex: 1 }}>
          <Text style={[s.hTitle, { color: dark ? '#fff' : C.ink }]} numberOfLines={1}>
            {title}
          </Text>
          {sub ? (
            <Text style={[s.hSub, { color: dark ? C.gold2 : C.muted }]} numberOfLines={1}>
              {sub}
            </Text>
          ) : null}
        </View>
        {right}
      </View>
    </View>
  );
}

export function Screen({ title, sub, right, back, children, refreshing, onRefresh, footer, scroll = true }) {
  return (
    <View style={{ flex: 1, backgroundColor: C.cream }}>
      <Header title={title} sub={sub} right={right} back={back} />
      {scroll ? (
        <ScrollView
          contentContainerStyle={{ padding: 16, paddingBottom: 40 }}
          refreshControl={onRefresh ? <RefreshControl refreshing={!!refreshing} onRefresh={onRefresh} /> : undefined}
          keyboardShouldPersistTaps="handled"
        >
          {children}
        </ScrollView>
      ) : (
        <View style={{ flex: 1, padding: 16 }}>{children}</View>
      )}
      {footer ? <View style={s.footer}>{footer}</View> : null}
    </View>
  );
}

export const Card = ({ children, style, onPress }) =>
  onPress ? (
    <Pressable onPress={onPress} style={({ pressed }) => [s.card, style, pressed && { opacity: 0.85 }]}>
      {children}
    </Pressable>
  ) : (
    <View style={[s.card, style]}>{children}</View>
  );

export function Btn({ title, onPress, kind = 'gold', loading, disabled, style, small }) {
  const bg = { gold: C.gold, dark: C.ink, light: '#fff', red: C.red, green: C.green }[kind];
  const fg = kind === 'light' ? C.ink : '#fff';
  return (
    <Pressable
      onPress={loading || disabled ? undefined : onPress}
      style={({ pressed }) => [
        s.btn,
        small && { paddingVertical: 8, paddingHorizontal: 12 },
        { backgroundColor: bg, opacity: disabled ? 0.5 : pressed ? 0.85 : 1, borderWidth: kind === 'light' ? 1 : 0, borderColor: C.line },
        style,
      ]}
    >
      {loading ? <ActivityIndicator color={fg} /> : <Text style={[s.btnT, { color: fg }, small && { fontSize: 13 }]}>{title}</Text>}
    </Pressable>
  );
}

export function Chip({ label, on, onPress }) {
  return (
    <Pressable onPress={onPress} style={[s.chip, on && { backgroundColor: C.ink, borderColor: C.ink }]}>
      <Text style={[s.chipT, on && { color: '#fff' }]}>{label}</Text>
    </Pressable>
  );
}

const PILL = {
  paid: ['#e1f2e7', C.green], done: ['#e1f2e7', C.green], approved: ['#e1f2e7', C.green], fixed: ['#e1f2e7', C.green], won: ['#e1f2e7', C.green], present: ['#e1f2e7', C.green], delivered: ['#e1f2e7', C.green],
  due: ['#fbe3e0', C.red], rejected: ['#fbe3e0', C.red], lost: ['#fbe3e0', C.red], absent: ['#fbe3e0', C.red], changes: ['#fbe3e0', C.red], late: ['#fbe3e0', C.red],
  running: ['#e2edf6', C.blue], in_progress: ['#e2edf6', C.blue], sent: ['#e2edf6', C.blue], visit_fixed: ['#e2edf6', C.blue], quote_sent: ['#e2edf6', C.blue],
};
export function Pill({ status, label }) {
  const [bg, fg] = PILL[status] || ['#fff3dc', C.amber];
  return (
    <View style={[s.pill, { backgroundColor: bg }]}>
      <Text style={{ color: fg, fontSize: 11.5, fontWeight: '700' }}>{label || String(status || '').replace(/_/g, ' ').replace(/^\w/, (c) => c.toUpperCase())}</Text>
    </View>
  );
}

export function Field({ label, style, ...props }) {
  return (
    <View style={{ marginBottom: 12 }}>
      {label ? <Text style={s.label}>{label}</Text> : null}
      <TextInput placeholderTextColor="#a8a196" style={[s.input, props.multiline && { minHeight: 80, textAlignVertical: 'top' }, style]} {...props} />
    </View>
  );
}

export const Label = ({ children, style }) => <Text style={[s.label, style]}>{children}</Text>;
export const H2 = ({ children, style }) => <Text style={[s.h2, style]}>{children}</Text>;
export const Muted = ({ children, style, numberOfLines }) => (
  <Text style={[{ color: C.muted, fontSize: 13 }, style]} numberOfLines={numberOfLines}>
    {children}
  </Text>
);

export function Row({ left, right, bold, style }) {
  return (
    <View style={[s.row, style]}>
      <Text style={[{ color: C.ink, flex: 1, fontSize: 14 }, bold && { fontWeight: '700' }]}>{left}</Text>
      <Text style={[{ color: C.ink, fontSize: 14 }, bold && { fontWeight: '700' }]}>{right}</Text>
    </View>
  );
}

export function Progress({ value }) {
  return (
    <View style={s.bar}>
      <View style={{ width: `${Math.max(0, Math.min(100, value || 0))}%`, height: '100%', backgroundColor: C.gold }} />
    </View>
  );
}

export function Stat({ label, value, sub, style }) {
  return (
    <View style={[s.card, { flex: 1, minWidth: 140 }, style]}>
      <Text style={{ color: C.muted, fontSize: 11, fontWeight: '700', letterSpacing: 0.6 }}>{label.toUpperCase()}</Text>
      <Text style={{ fontSize: 22, fontWeight: '800', color: C.ink, marginTop: 4 }}>{value}</Text>
      {sub ? <Muted>{sub}</Muted> : null}
    </View>
  );
}

export const Loading = () => (
  <View style={{ padding: 40, alignItems: 'center' }}>
    <ActivityIndicator color={C.gold} size="large" />
  </View>
);
export const Empty = ({ text }) => (
  <View style={{ padding: 30, alignItems: 'center' }}>
    <Muted style={{ textAlign: 'center' }}>{text}</Muted>
  </View>
);
export const ErrorBox = ({ error, onRetry }) =>
  error ? (
    <Card style={{ borderColor: '#f1c4be', backgroundColor: '#fdf1ef' }}>
      <Text style={{ color: C.red }}>{error}</Text>
      {onRetry ? <Btn small kind="light" title="Retry" onPress={onRetry} style={{ marginTop: 8, alignSelf: 'flex-start' }} /> : null}
    </Card>
  ) : null;

export const s = StyleSheet.create({
  header: { paddingHorizontal: 18, paddingBottom: 14 },
  hTitle: { fontSize: 20, fontWeight: '800' },
  hSub: { fontSize: 13, marginTop: 2 },
  card: { backgroundColor: C.card, borderRadius: 14, borderWidth: 1, borderColor: C.line, padding: 14, marginBottom: 12 },
  btn: { backgroundColor: C.gold, borderRadius: 10, paddingVertical: 13, paddingHorizontal: 18, alignItems: 'center', justifyContent: 'center' },
  btnT: { color: '#fff', fontWeight: '700', fontSize: 15 },
  chip: { borderWidth: 1, borderColor: C.line, backgroundColor: '#fff', borderRadius: 20, paddingVertical: 7, paddingHorizontal: 13, marginRight: 8, marginBottom: 8 },
  chipT: { color: C.ink, fontWeight: '600', fontSize: 13 },
  pill: { borderRadius: 20, paddingVertical: 3, paddingHorizontal: 9, alignSelf: 'flex-start' },
  label: { color: C.muted, fontWeight: '700', fontSize: 12, marginBottom: 6 },
  input: { borderWidth: 1, borderColor: C.line, backgroundColor: '#fff', borderRadius: 10, paddingHorizontal: 12, paddingVertical: 11, fontSize: 15, color: C.ink },
  h2: { fontSize: 16, fontWeight: '800', color: C.ink, marginBottom: 10 },
  row: { flexDirection: 'row', justifyContent: 'space-between', paddingVertical: 7, borderBottomWidth: 1, borderBottomColor: '#f0ebe2' },
  bar: { height: 8, backgroundColor: '#eee7da', borderRadius: 6, overflow: 'hidden' },
  footer: { padding: 14, borderTopWidth: 1, borderTopColor: C.line, backgroundColor: '#fff' },
});
