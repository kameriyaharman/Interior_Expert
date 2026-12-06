import { Pressable, Text, View } from 'react-native';
import { router } from 'expo-router';
import { Btn, Card, ErrorBox, H2, Loading, Muted, Screen, Stat, notify } from '../../components/ui';
import { api } from '../../lib/api';
import { useAuth } from '../../lib/auth';
import { useLoad } from '../../lib/useLoad';
import { C, inr } from '../../lib/theme';

export default function OwnerHome() {
  const { config, logout } = useAuth();
  const { data: d, error, loading, reload } = useLoad('owner/dashboard');
  const hour = new Date().getHours();
  const greet = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
  const act = async (a, status) => { try { await api.post(`approvals/${a.type}/${a.id}`, { status }); reload(); } catch (e) { notify('Error', e.message); } };
  return (
    <Screen title={greet} sub={`Owner · ${config?.company_name || 'Interior Expert'}`} refreshing={loading} onRefresh={reload}
      right={<Pressable onPress={() => router.push('/(team)/today')}><Text style={{ color: C.gold2, fontWeight: '700' }}>Site view</Text></Pressable>}>
      <ErrorBox error={error} onRetry={reload} />
      {!d && loading ? <Loading /> : null}
      {d ? (
        <>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 10 }}>
            <Stat label="New leads (week)" value={d.new_leads_week} />
            <Stat label="Site visits" value={d.visits_week} sub="this week" />
            <Stat label="Running projects" value={d.running_projects} />
            <Stat label={`Collected (${d.month_label.split(' ')[0].slice(0, 3)})`} value={d.collected_label} />
            <Stat label="Receivable" value={d.receivable_label} />
            <Stat label="Vendor due" value={d.vendor_due_label} />
          </View>
          <H2 style={{ marginTop: 8 }}>Needs your approval</H2>
          {!d.approvals.length ? <Card><Muted>All clear 🎉</Muted></Card> : null}
          {d.approvals.map((a) => (
            <Card key={a.type + a.id}>
              <Text style={{ fontWeight: '700', color: C.ink }}>{a.title}</Text>
              <Muted>{a.sub}{a.amount ? ' · ' + inr(a.amount) : ''}</Muted>
              <View style={{ flexDirection: 'row', gap: 8, marginTop: 8 }}>
                <Btn small kind="green" title={a.type === 'payment' ? 'Received ✓' : 'Approve'} onPress={() => act(a, 'approved')} />
                {a.type === 'material' ? <Btn small kind="light" title="Reject" onPress={() => act(a, 'rejected')} /> : null}
              </View>
            </Card>
          ))}
        </>
      ) : null}
      <Btn kind="light" title="Logout" onPress={async () => { await logout(); router.replace('/login'); }} style={{ marginTop: 20 }} />
    </Screen>
  );
}
