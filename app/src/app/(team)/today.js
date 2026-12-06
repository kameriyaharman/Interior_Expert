import { Text, View } from 'react-native';
import * as Linking from 'expo-linking';
import { router } from 'expo-router';
import { Btn, Card, Empty, ErrorBox, H2, Loading, Muted, Pill, Progress, Screen, notify } from '../../components/ui';
import { api } from '../../lib/api';
import { useAuth } from '../../lib/auth';
import { useLoad } from '../../lib/useLoad';
import { C } from '../../lib/theme';

export default function Today() {
  const { user } = useAuth();
  const { data, error, loading, reload } = useLoad('team/today');
  const done = async (id) => { try { await api.post(`visits/${id}/done`); reload(); } catch (e) { notify('Error', e.message); } };
  return (
    <Screen title="Today" sub={`${user?.name || ''} · ${user?.role === 'designer' ? 'Designer' : user?.role === 'supervisor' ? 'Site supervisor' : 'Owner'}`} refreshing={loading} onRefresh={reload}>
      <ErrorBox error={error} onRetry={reload} />
      {loading && !data ? <Loading /> : null}
      <H2>Site visits</H2>
      {data && !data.visits.length ? <Card><Muted>No visits today</Muted></Card> : null}
      {(data?.visits || []).map((v) => (
        <Card key={v.id}>
          <Text style={{ fontWeight: '800', color: C.ink }}>Site visit — {v.lead_name || 'Customer'}</Text>
          <Muted>{v.home_type ? v.home_type + ' · ' : ''}{v.address}</Muted>
          <Text style={{ color: C.ink, marginTop: 4 }}>⏰ {v.date_label} · {v.visit_time}</Text>
          <View style={{ flexDirection: 'row', gap: 8, marginTop: 10, flexWrap: 'wrap' }}>
            <Btn small kind="light" title="📍 Navigate" onPress={() => Linking.openURL('https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(v.address))} />
            {v.lead_phone ? <Btn small kind="light" title="📞 Call" onPress={() => Linking.openURL('tel:' + v.lead_phone)} /> : null}
            {v.floor_plan ? <Btn small kind="light" title="Floor plan" onPress={() => Linking.openURL(v.floor_plan)} /> : null}
            <Btn small title="📐 Measure" onPress={() => router.push({ pathname: '/(team)/measure', params: { visit_id: v.id, label: v.lead_name } })} />
            <Btn small kind="green" title="✓ Done" onPress={() => done(v.id)} />
          </View>
        </Card>
      ))}
      <H2 style={{ marginTop: 6 }}>Running sites</H2>
      {data && !data.sites.length ? <Empty text="No running sites assigned" /> : null}
      {(data?.sites || []).map((p) => (
        <Card key={p.id}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
            <Text style={{ fontWeight: '800', color: C.ink, flex: 1 }}>{p.customer_name || p.title}</Text>
            <Pill status={p.delay_days > 0 ? 'late' : p.status} label={p.delay_days > 0 ? `${p.delay_days} d late` : undefined} />
          </View>
          <Muted>{p.code} · {p.stage} · 👷 {p.workers_today} workers today</Muted>
          <View style={{ marginVertical: 8 }}><Progress value={p.progress} /></View>
          <View style={{ flexDirection: 'row', gap: 8, flexWrap: 'wrap' }}>
            <Btn small title="📷 Update" onPress={() => router.push({ pathname: '/(team)/daily', params: { pid: p.id } })} />
            <Btn small kind="light" title="👷 Attendance" onPress={() => router.push(`/attendance?pid=${p.id}`)} />
            <Btn small kind="light" title="📦 Material" onPress={() => router.push({ pathname: '/(team)/material', params: { pid: p.id } })} />
            <Btn small kind="light" title="✅ Snags" onPress={() => router.push(`/snags?pid=${p.id}`)} />
          </View>
        </Card>
      ))}
    </Screen>
  );
}
