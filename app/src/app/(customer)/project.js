import { Text, View } from 'react-native';
import { router } from 'expo-router';
import { Btn, Card, ErrorBox, H2, Loading, Muted, Pill, Progress, Screen } from '../../components/ui';
import { useProject } from '../../lib/useMyProject';
import { useLoad } from '../../lib/useLoad';
import { C } from '../../lib/theme';
import Timeline from '../../components/Timeline';

export default function MyProject() {
  const { project: p, loading, error, reload } = useProject();
  const visits = useLoad('visits');
  if (loading && !p) return <Screen title="My project"><Loading /></Screen>;
  if (!p) {
    return (
      <Screen title="My project" refreshing={loading} onRefresh={reload}>
        <ErrorBox error={error} onRetry={reload} />
        <Card>
          <H2>No project yet</H2>
          <Muted>Book a free site visit. After measurement our designer sends a room-wise quotation here in the app.</Muted>
          <Btn title="📐 Book FREE site visit" onPress={() => router.push('/book-visit')} style={{ marginTop: 12 }} />
        </Card>
        {(visits.data?.visits || []).map((v) => (
          <Card key={v.id}>
            <Text style={{ fontWeight: '700', color: C.ink }}>Site visit · {v.date_label} · {v.visit_time}</Text>
            <Muted>{v.address}</Muted>
            <View style={{ marginTop: 6 }}><Pill status={v.status} /></View>
          </Card>
        ))}
      </Screen>
    );
  }
  const pendingDesigns = (p.designs3d || []).filter((d) => d.status === 'pending').length;
  const quote = (p.quotations || [])[0];
  return (
    <Screen title="My project" sub={p.title} refreshing={loading} onRefresh={reload}>
      <Card>
        <View style={{ flexDirection: 'row', justifyContent: 'space-between', marginBottom: 8 }}>
          <Text style={{ fontWeight: '800', color: C.ink }}>Overall progress</Text>
          <Text style={{ fontWeight: '800', color: C.gold }}>{p.progress}%</Text>
        </View>
        <Progress value={p.progress} />
        <Muted style={{ marginTop: 8 }}>{p.handover_label ? `Handover on ${p.handover_label}` : ''}{p.supervisor_name ? ` · Supervisor ${p.supervisor_name}` : ''}</Muted>
      </Card>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', marginHorizontal: -5 }}>
        {[
          ['📷', 'Site updates', `/site-updates?pid=${p.id}`, p.updates?.length ? `${p.updates.length} updates` : ''],
          ['🎨', '3D designs', `/designs3d?pid=${p.id}`, pendingDesigns ? `${pendingDesigns} to approve` : ''],
          ['🧾', 'Quotation', quote ? `/quotation/${quote.id}` : null, quote ? quote.number : 'Coming soon'],
          ['🛡', 'Warranty & service', `/warranty?pid=${p.id}`, ''],
        ].map(([icon, label, href, sub]) => (
          <View key={label} style={{ width: '50%', padding: 5 }}>
            <Card style={{ marginBottom: 0 }} onPress={href ? () => router.push(href) : undefined}>
              <Text style={{ fontSize: 22 }}>{icon}</Text>
              <Text style={{ fontWeight: '700', color: C.ink, marginTop: 4 }}>{label}</Text>
              {sub ? <Text style={{ color: sub.includes('approve') ? C.red : C.muted, fontSize: 12 }}>{sub}</Text> : null}
            </Card>
          </View>
        ))}
      </View>
      <Card style={{ marginTop: 10 }}>
        <H2>Timeline</H2>
        <Timeline stages={p.stages} />
      </Card>
      {p.updates?.[0] ? (
        <Card onPress={() => router.push(`/site-updates?pid=${p.id}`)}>
          <Muted>Latest from site · {p.updates[0].when}</Muted>
          <Text style={{ fontWeight: '700', color: C.ink, marginTop: 4 }}>{p.updates[0].text}</Text>
        </Card>
      ) : null}
    </Screen>
  );
}
