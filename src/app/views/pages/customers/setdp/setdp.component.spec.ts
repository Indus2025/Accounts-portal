import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SetdpComponent } from './setdp.component';

describe('SetdpComponent', () => {
  let component: SetdpComponent;
  let fixture: ComponentFixture<SetdpComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ SetdpComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(SetdpComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
