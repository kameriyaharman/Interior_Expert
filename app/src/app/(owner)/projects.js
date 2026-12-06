import { Text, View } from 'react-native';
import { router } from 'expo-router';
import { Card, Empty, Loading, Muted, Pill, Progress, Screen } from '../../components/ui';
import { useLoad } from '../../lib/useLoad';
import { C, inr } from '../../lib/theme';

export default function Projects() {
  const { data, loading, reload } = useLoad('my/projects');
  const running = (data?.projects || []).filter((p) => !['completed'].includes(p.status));
  return (
    <Screen title="Projects" sub={data ? `${running.length} running` : ' '} refreshing={loading} onRefresh={reload}>
      {!data && loading ? <Loading /> : null}
      {data && !data.projects.length ? <Empty text="No projects yet" /> : null}
      {(data?.projects || []).map((p) => (
        <Card key={p.id} onPress={() => router.push(`/project/${p.id}`)}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
            <Text style={{ fontWeight: '800', color: C.ink, flex: 1 }}>{p.customer_name || p.title}</Text>
            <Text style={{ fontWeight: '800', color: C.gold }}>{p.progress}%</Text>
          </View>
          <Muted>{p.code} · {p.home_type} · {p.stage}</Muted>
          <View style={{ marginVertical: 8 }}><Progress value={p.progress} /></View>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
            <Muted>{inr(p.contract_value)}{p.handover_label ? ' · handover ' + p.handover_label : ''}</Muted>
            {p.delay_days > 0 ? <Pill status="late" label={`⚠ ${p.delay_days} days late`} /> : <Pill status={p.status} />}
          </View>
        </Card>
      ))}
    </Screen>
  );
}
