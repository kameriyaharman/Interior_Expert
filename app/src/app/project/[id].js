import { Text, View } from 'react-native';
import * as Linking from 'expo-linking';
import { router, useLocalSearchParams } from 'expo-router';
import { Btn, Card, H2, Loading, Muted, Pill, Progress, Row, Screen } from '../../components/ui';
import Timeline from '../../components/Timeline';
import { useAuth } from '../../lib/auth';
import { useProject } from '../../lib/useMyProject';
import { C, inr } from '../../lib/theme';

export default function ProjectDetail() {
  const { id } = useLocalSearchParams();
  const { user } = useAuth();
  const { project: p, loading, reload } = useProject(id);
  if (!p) return <Screen back title="Project"><Loading /></Screen>;
  const pnl = p.pnl;
  return (
    <Screen back title={p.customer_name || p.title} sub={`${p.code} · ${p.address || ''}`} refreshing={loading} onRefresh={reload}>
      <Card>
        <View style={{ flexDirection: 'row', justifyContent: 'space-between', marginBottom: 8 }}>
          <Text style={{ fontWeight: '800', color: C.ink }}>{p.stage}</Text>
          <Text style={{ fontWeight: '800', color: C.gold }}>{p.progress}%</Text>
        </View>
        <Progress value={p.progress} />
        <Muted style={{ marginTop: 6 }}>Handover {p.handover_label || '—'} · Supervisor {p.supervisor_name || '—'}</Muted>
        {p.customer_phone ? <Btn small kind="light" title={'📞 Call customer'} onPress={() => Linking.openURL('tel:' + p.customer_phone)} style={{ marginTop: 8, alignSelf: 'flex-start' }} /> : null}
      </Card>
      {pnl ? (
        <Card>
          <H2>Project P&L</H2>
          <Row left="Contract value (excl. GST)" right={inr(pnl.contract_ex_gst)} bold />
          <Row left="Received" right={inr(pnl.received)} />
          <Row left="Balance" right={inr(pnl.balance)} />
          <Text style={{ fontWeight: '700', color: C.muted, marginTop: 10 }}>Costs so far</Text>
          {Object.entries(pnl.costs).map(([k, v]) => <Row key={k} left={k[0].toUpperCase() + k.slice(1)} right={inr(v)} />)}
          <Row left="Total cost" right={inr(pnl.total_cost)} bold />
          <Row left="Profit so far" right={inr(pnl.profit)} bold />
          <Row left="Margin" right={pnl.margin + '%'} />
        </Card>
      ) : null}
      <Card>
        <H2>Payments</H2>
        {p.payments.milestones.map((m) => <View key={m.id} style={{ flexDirection: 'row', justifyContent: 'space-between', paddingVertical: 6 }}><Text style={{ color: C.ink, flex: 1 }}>{m.name}</Text><Text style={{ color: C.ink, marginRight: 8 }}>{inr(m.amount)}</Text><Pill status={m.status} /></View>)}
      </Card>
      <Card><H2>Timeline</H2><Timeline stages={p.stages} /></Card>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
        <Btn small kind="light" title="📷 Site updates" onPress={() => router.push(`/site-updates?pid=${p.id}`)} />
        <Btn small kind="light" title="🎨 3D designs" onPress={() => router.push(`/designs3d?pid=${p.id}`)} />
        <Btn small kind="light" title="✅ Snags" onPress={() => router.push(`/snags?pid=${p.id}`)} />
        <Btn small kind="light" title="👷 Attendance" onPress={() => router.push(`/attendance?pid=${p.id}`)} />
        {p.quotations?.[0] ? <Btn small kind="light" title="🧾 Quotation" onPress={() => router.push(`/quotation/${p.quotations[0].id}`)} /> : null}
      </View>
    </Screen>
  );
}
