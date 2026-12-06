import { Text, View } from 'react-native';
import { C } from '../lib/theme';

export default function Timeline({ stages }) {
  return (stages || []).map((s, i) => (
    <View key={s.id} style={{ flexDirection: 'row', alignItems: 'flex-start' }}>
      <View style={{ alignItems: 'center', width: 26 }}>
        <View style={{ width: 14, height: 14, borderRadius: 7, marginTop: 3, backgroundColor: s.status === 'done' ? C.green : s.status === 'in_progress' ? C.gold : '#d9d2c5' }} />
        {i < stages.length - 1 ? <View style={{ width: 2, flex: 1, minHeight: 22, backgroundColor: '#e6dfd3' }} /> : null}
      </View>
      <View style={{ flex: 1, flexDirection: 'row', justifyContent: 'space-between', paddingBottom: 12 }}>
        <Text style={{ color: C.ink, fontWeight: s.status === 'in_progress' ? '800' : '500' }}>{s.name}</Text>
        <Text style={{ color: s.status === 'in_progress' ? C.gold : C.muted, fontWeight: '600' }}>{s.status === 'in_progress' ? 'In progress' : s.date_label}</Text>
      </View>
    </View>
  ));
}

